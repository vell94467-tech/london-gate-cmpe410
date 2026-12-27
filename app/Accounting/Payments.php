<?php

namespace App\Accounting;

use Illuminate\Support\Facades\DB;

class Payments
{
    public function __construct(private Ledger $ledger, private Documents $documents) {}

    public function post(array $data, int $actor): int
    {
        return DB::transaction(function () use ($data, $actor) {
            $this->ledger->lock($data['date']);
            $kind = $data['kind'];
            $c = $data['currency'];
            $customer = str_starts_with($kind, 'customer');
            $party = DB::table('acct_parties')->where('id', $data['party_id'])->lockForUpdate()->first();
            if (! $party || $party->kind !== ($customer ? 'customer' : 'supplier')) {
                Money::fail('party_id', 'Choose the correct customer or supplier.');
            }
            $refund = str_ends_with($kind, 'refund');
            $apply = str_ends_with($kind, 'apply');
            $allocations = [];
            $allocated = 0;
            $parts = [];
            $amount = 0;
            $lines = [];
            foreach ($data['allocations'] ?? [] as $entry) {
                $doc = DB::table('acct_documents')->where('id', $entry['document_id'])->lockForUpdate()->first();
                $expected = $refund ? ($customer ? 'credit_note' : 'purchase_return') : ($customer ? 'invoice' : 'bill');
                if (! $doc || $doc->status !== 'posted' || $doc->kind !== $expected || $doc->party_id !== $party->id || $doc->currency !== $c || isset($allocations[$doc->id])) {
                    Money::fail('allocations', 'Select each matching posted document once, in the payment currency.');
                }
                $value = Money::cents($entry['amount']);
                if (! $value || $value > $this->documents->balance($doc->id)) {
                    Money::fail('allocations', 'An allocation exceeds the outstanding document balance.');
                }
                $allocated = Money::limit($allocated + $value);
                $allocations[$doc->id] = $value;
            }
            if ($apply) {
                $amount = $allocated;
                if (! $amount) {
                    Money::fail('allocations', 'Allocate a deposit or advance to at least one document.');
                }
            } else {
                foreach ($data['parts'] as $part) {
                    $account = DB::table('acct_accounts')->find($part['account_id']);
                    $value = Money::cents($part['amount']);
                    if (! $account || ! $account->active || ! in_array($account->category, ['cash', 'bank']) || $account->currency !== $c || ! $value) {
                        Money::fail('parts', 'Use an active cash or bank account matching the currency, with a positive amount.');
                    }
                    $parts[] = ['account_id' => $account->id, 'account_name' => $account->name, 'amount' => $value];
                    $amount = Money::limit($amount + $value);
                    $incoming = ($customer && ! $refund) || (! $customer && $refund);
                    $lines[] = ['account_id' => $account->id, 'debit' => $incoming ? $value : 0, 'credit' => $incoming ? 0 : $value];
                }
            }
            if (! $amount || $allocated > $amount) {
                Money::fail('allocations', 'Allocations cannot exceed the payment total.');
            }
            $unallocated = $amount - $allocated;
            $deposit = $this->ledger->deposit($party->id, $party->kind, $c);
            if (($apply && $amount > $deposit) || ($refund && $unallocated > $deposit)) {
                Money::fail('amount', 'There is insufficient available deposit or advance for this action.');
            }
            $control = $customer ? 'receivable' : 'payable';
            $depositAccount = $customer ? 'customer_deposit' : 'supplier_advance';
            if ($allocated) {
                $lines[] = $this->ledger->line($control, $c, ($customer === $refund) ? $allocated : 0, ($customer !== $refund) ? $allocated : 0, $party->id);
            }
            $depositValue = $apply ? $amount : $unallocated;
            if ($depositValue) {
                $depositDebit = ($customer && ($refund || $apply)) || (! $customer && ! $refund && ! $apply);
                $lines[] = $this->ledger->line($depositAccount, $c, $depositDebit ? $depositValue : 0, $depositDebit ? 0 : $depositValue, $party->id);
            }
            $number = $this->ledger->number('PAY', $data['date']);
            $id = DB::table('acct_payments')->insertGetId(['number' => $number, 'kind' => $kind, 'party_id' => $party->id, 'date' => $data['date'], 'currency' => $c,
                'amount' => $amount, 'unallocated' => $unallocated, 'parts' => json_encode($parts), 'notes' => $data['notes'] ?? null, 'journal_id' => 0, 'created_by' => $actor, 'status' => 'draft']);
            foreach ($allocations as $document => $value) {
                DB::table('acct_allocations')->insert(['payment_id' => $id, 'document_id' => $document, 'amount' => $value]);
            }
            $journal = $this->ledger->post($data['date'], $c, 'payment', $id, $number, $lines, $actor);
            DB::table('acct_payments')->where('id', $id)->update(['journal_id' => $journal, 'status' => 'posted']);
            $this->ledger->audit($actor, 'post', 'payment', $id, $data['notes'] ?? $number, ['journal_id' => $journal]);

            return $id;
        });
    }

    public function reverse(int $id, string $date, string $reason, int $actor): void
    {
        DB::transaction(function () use ($id, $date, $reason, $actor) {
            $this->ledger->lock($date);
            $payment = DB::table('acct_payments')->where('id', $id)->lockForUpdate()->first();
            if (! $payment || $payment->status !== 'posted') {
                Money::fail('payment', 'Only posted payments can be reversed.');
            }
            $party = DB::table('acct_parties')->find($payment->party_id);
            $deposit = $this->ledger->deposit($party->id, $party->kind, $payment->currency);
            if (in_array($payment->kind, ['customer_receipt', 'supplier_payment']) && $payment->unallocated > $deposit) {
                Money::fail('reason', 'This deposit or advance has already been used. Reverse its allocation or refund first.');
            }
            foreach (DB::table('acct_allocations')->where('payment_id', $id)->get() as $allocation) {
                $doc = DB::table('acct_documents')->find($allocation->document_id);
                if ($doc->status !== 'posted') {
                    Money::fail('reason', 'Reverse dependent document corrections first.');
                }
            }
            $journal = $this->ledger->reverse($payment->journal_id, $date, $reason, $actor);
            DB::table('acct_payments')->where('id',$id)->update(['status' => 'reversed', 'reversal_journal_id' => $journal, 'reversal_reason' => $reason]);
            $this->ledger->audit($actor,'reverse','payment',$id,$reason);
        });
    }
}
