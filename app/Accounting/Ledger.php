<?php

namespace App\Accounting;

use Illuminate\Support\Facades\DB;

class Ledger
{
    public function lock(string $date): object
    {
        $company = DB::table('acct_company')->where('id', 1)->lockForUpdate()->first();
        if (DB::table('acct_periods')->where('status', 'closed')->where('start', '<=', $date)->where('end', '>=', $date)->exists()) {
            Money::fail('date', 'This accounting period is closed. Choose an open accounting date.');
        }

        return $company;
    }

    public function number(string $prefix, string $date): string
    {
        $company = DB::table('acct_company')->where('id', 1)->lockForUpdate()->first();
        DB::table('acct_company')->where('id', 1)->increment('next_number');

        return $company->number_prefix.'-'.$prefix.'-'.substr($date, 0, 4).'-'.str_pad((string) $company->next_number, 6, '0', STR_PAD_LEFT);
    }

    public function account(string $category, string $currency): int
    {
        $id = DB::table('acct_accounts')->where(compact('category', 'currency'))->where('system', true)->where('active', true)->value('id');
        if (! $id) {
            Money::fail('account', 'The required account is unavailable: '.$category.' '.$currency);
        }

        return (int) $id;
    }

    public function line(string $category, string $currency, int $debit = 0, int $credit = 0, ?int $party = null): array
    {
        return ['account_id' => $this->account($category, $currency), 'debit' => $debit, 'credit' => $credit, 'party_id' => $party];
    }

    public function post(string $date, string $currency, string $type, ?int $source, string $description, array $lines, int $actor, ?int $reverses = null): int
    {
        if (! DB::transactionLevel()) {
            return DB::transaction(fn () => $this->post($date, $currency, $type, $source, $description, $lines, $actor, $reverses));
        }
        $this->lock($date);
        $lines = array_values(array_filter($lines, fn ($l) => ($l['debit'] ?? 0) || ($l['credit'] ?? 0)));
        $debit = 0;
        $credit = 0;
        foreach ($lines as &$line) {
            $line += ['debit' => 0, 'credit' => 0, 'party_id' => null];
            Money::limit($line['debit']);
            Money::limit($line['credit']);
            if ($line['debit'] && $line['credit']) {
                Money::fail('lines', 'A journal line must have either a debit or a credit.');
            }
            $account = DB::table('acct_accounts')->find($line['account_id']);
            if (! $account || ! $account->active || $account->currency !== $currency) {
                Money::fail('lines', 'All accounts must be active and use the journal currency.');
            }
            if (in_array($account->category, ['receivable', 'payable', 'customer_deposit', 'supplier_advance'])) {
                $party = DB::table('acct_parties')->find($line['party_id']);
                $kind = in_array($account->category, ['receivable', 'customer_deposit']) ? 'customer' : 'supplier';
                if (! $party || $party->kind !== $kind) {
                    Money::fail('lines', 'Control account entries require a matching customer or supplier.');
                }
            }
            $debit += $line['debit'];
            $credit += $line['credit'];
        }
        unset($line);
        if (count($lines) < 2 || $debit !== $credit || ! $debit) {
            Money::fail('lines', 'The journal must balance and contain at least two non-zero lines.');
        }
        $id = DB::table('acct_journals')->insertGetId([
            'number' => $this->number('JV', $date), 'date' => $date, 'currency' => $currency, 'status' => 'draft', 'source_type' => $type, 'source_id' => $source,
            'description' => $description, 'created_by' => $actor, 'reverses_id' => $reverses,
        ]);
        foreach ($lines as $line) {
            DB::table('acct_journal_lines')->insert($line + ['journal_id' => $id]);
        }
        DB::table('acct_journals')->where('id', $id)->update(['status' => 'posted']);
        $this->audit($actor, 'post', 'journal', $id, $description, ['debit' => $debit, 'credit' => $credit]);

        return $id;
    }

    public function reverse(int $journal, string $date, string $reason, int $actor): int
    {
        if (! DB::transactionLevel()) {
            return DB::transaction(fn () => $this->reverse($journal, $date, $reason, $actor));
        }
        $this->lock($date);
        $original = DB::table('acct_journals')->where('id', $journal)->lockForUpdate()->first();
        if (! $original || $original->status !== 'posted' || $original->reverses_id || DB::table('acct_journals')->where('reverses_id', $journal)->exists()) {
            Money::fail('reason', 'This journal cannot be reversed again.');
        }
        $lines = DB::table('acct_journal_lines')->where('journal_id', $journal)->get()->map(fn ($l) => [
            'account_id' => $l->account_id, 'party_id' => $l->party_id, 'debit' => (int) $l->credit, 'credit' => (int) $l->debit,
        ])->all();

        return $this->post($date, $original->currency, 'reversal', $original->source_id, $reason, $lines, $actor, $journal);
    }

    public function balance(int $account, ?int $party = null, ?string $asOf = null): int
    {
        $query = DB::table('acct_journal_lines as l')->join('acct_journals as j', 'j.id', '=', 'l.journal_id')->where('j.status', 'posted')->where('l.account_id', $account);
        if ($party !== null) {
            $query->where('l.party_id', $party);
        }
        if ($asOf) {
            $query->where('j.date', '<=', $asOf);
        }
        $row = $query->selectRaw('COALESCE(SUM(l.debit),0) as debit, COALESCE(SUM(l.credit),0) as credit')->first();

        return (int) $row->debit - (int) $row->credit;
    }

    public function deposit(int $party, string $kind, string $currency): int
    {
        $customer = $kind === 'customer';

        return $this->balance($this->account($customer ? 'customer_deposit' : 'supplier_advance', $currency), $party) * ($customer ? -1 : 1);
    }

    public function audit(int $actor, string $action, string $type, int $id, string $reason, array $details = []): void
    {
        DB::table('acct_audit')->insert(['user_id' => $actor, 'action' => $action, 'entity_type' => $type, 'entity_id' => $id, 'reason' => $reason, 'details' => json_encode($details)]);
    }
}
