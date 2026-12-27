<?php

namespace App\Accounting;

use Illuminate\Support\Facades\DB;

class Reports
{
    public function __construct(private Ledger $ledger, private Documents $documents) {}

    public function financial(string $currency, string $start, string $end): array
    {
        $rows = [];
        $revenue = 0;
        $expenses = 0;
        $assets = 0;
        $liabilities = 0;
        $equity = 0;
        $netToDate = 0;
        foreach (DB::table('acct_accounts')->where('currency', $currency)->orderBy('code')->get() as $account) {
            $q = DB::table('acct_journal_lines as l')->join('acct_journals as j', 'j.id', '=', 'l.journal_id')->where('j.status', 'posted')->where('l.account_id', $account->id);
            $period = (clone $q)->whereBetween('j.date', [$start, $end])->selectRaw('COALESCE(SUM(l.debit),0) as debit, COALESCE(SUM(l.credit),0) as credit')->first();
            $closing = $this->ledger->balance($account->id, null, $end);
            $opening = $this->ledger->balance($account->id, null, date('Y-m-d', strtotime($start.' -1 day')));
            $movement = (int) $period->debit - (int) $period->credit;
            if ($account->type === 'revenue') {
                $revenue -= $movement;
                $netToDate -= $closing;
            }
            if (in_array($account->type, ['cost_of_sales', 'expense'])) {
                $expenses += $movement;
                $netToDate -= $closing;
            }
            if ($account->type === 'asset') {
                $assets += $closing;
            }
            if ($account->type === 'liability') {
                $liabilities -= $closing;
            }
            if ($account->type === 'equity') {
                $equity -= $closing;
            }
            $rows[] = (array) $account + ['opening' => $opening, 'debit' => (int) $period->debit, 'credit' => (int) $period->credit, 'closing' => $closing, 'movement' => $movement];
        }
        $cash = array_values(array_filter($rows, fn ($r) => in_array($r['category'], ['cash', 'bank'])));

        return compact('currency', 'start', 'end', 'rows', 'revenue', 'expenses', 'assets', 'liabilities', 'equity', 'netToDate', 'cash') + [
            'profit' => $revenue - $expenses, 'trial_difference' => array_sum(array_column($rows, 'closing')),
            'balance_difference' => $assets - $liabilities - $equity - $netToDate,
            'cash_movement' => array_sum(array_column($cash, 'movement')), 'cash_balance' => array_sum(array_column($cash, 'closing')),
        ];
    }

    public function aged(string $kind, string $currency, string $asOf): array
    {
        $type = $kind === 'customer' ? 'invoice' : 'bill';
        $rows = [];
        foreach (DB::table('acct_documents as d')->join('acct_parties as p', 'p.id', '=', 'd.party_id')->where('d.kind', $type)->where('d.status', 'posted')->where('d.currency', $currency)->where('d.date', '<=', $asOf)->select('d.*', 'p.name as party_name')->get() as $doc) {
            // Aging is a current settlement view; financial reports use journal dates.
            $balance = $this->documents->balance($doc->id);
            if (! $balance) {
                continue;
            }
            $settled = (int) $doc->total - $balance;
            $schedule = DB::table('acct_installments')->where('document_id', $doc->id)->orderBy('due_date')->get();
            if ($schedule->isEmpty()) {
                $schedule = collect([(object) ['due_date' => $doc->due_date ?? $doc->date, 'amount' => $doc->total]]);
            }
            foreach ($schedule as $entry) {
                $applied = min($settled, (int) $entry->amount);
                $settled -= $applied;
                $amount = (int) $entry->amount - $applied;
                if (! $amount) {
                    continue;
                }
                $days = (int) floor((strtotime($asOf) - strtotime($entry->due_date)) / 86400);
                $bucket = $days <= 0 ? 'current' : ($days <= 30 ? '1–30' : ($days <= 60 ? '31–60' : ($days <= 90 ? '61–90' : '90+')));
                $rows[] = ['id' => $doc->id, 'number' => $doc->number, 'party_id' => $doc->party_id, 'party_name' => $doc->party_name, 'due_date' => $entry->due_date, 'amount' => $amount, 'days' => $days, 'bucket' => $bucket];
            }
        }
        usort($rows, fn ($a, $b) => strcmp($a['due_date'], $b['due_date']));
        $buckets = ['current' => 0, '1–30' => 0, '31–60' => 0, '61–90' => 0, '90+' => 0];
        foreach ($rows as $row) {
            $buckets[$row['bucket']] += $row['amount'];
        }

        return compact('rows', 'buckets', 'currency', 'kind', 'asOf');
    }

    public function party(object $party, string $currency): array
    {
        $control = $this->ledger->account($party->kind === 'customer' ? 'receivable' : 'payable', $currency);
        $history = DB::table('acct_journal_lines as l')->join('acct_journals as j', 'j.id', '=', 'l.journal_id')->where('j.status', 'posted')->where('l.account_id', $control)->where('l.party_id', $party->id)->orderBy('j.date')->orderBy('j.id')->select('j.number', 'j.date', 'j.description', 'j.source_type', 'j.source_id', 'l.debit', 'l.credit')->get();
        $running = 0;
        $transactions = $history->map(function ($line) use (&$running, $party) {
            $running += ((int) $line->debit - (int) $line->credit) * ($party->kind === 'customer' ? 1 : -1);

            return (array) $line + ['balance' => $running];
        });
        $documents = DB::table('acct_documents')->where('party_id', $party->id)->where('currency', $currency)->orderByDesc('id')->get()->map(fn ($d) => $this->documents->decorate($d));
        $payments = DB::table('acct_payments')->where('party_id', $party->id)->where('currency', $currency)->orderByDesc('id')->get();
        $deposits = $this->ledger->deposit($party->id, $party->kind, $currency);
        $depositAccount = $this->ledger->account($party->kind === 'customer' ? 'customer_deposit' : 'supplier_advance', $currency);
        $depositHistory = DB::table('acct_journal_lines as l')->join('acct_journals as j', 'j.id', '=', 'l.journal_id')->where('j.status', 'posted')->where('l.account_id', $depositAccount)->where('l.party_id', $party->id)->orderBy('j.date')->orderBy('j.id')->select('j.number','j.date','j.description','l.debit','l.credit')->get();

        return ['party' => (array) $party, 'currency' => $currency, 'balance' => $running, 'deposits' => $deposits, 'transactions' => $transactions, 'depositHistory' => $depositHistory, 'documents' => $documents, 'payments' => $payments];
    }
}
