<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvoiceData
{
    private array $paymentCache = [];
    private ?bool $paymentsReady = null;

    public function loadPayments(iterable $invoices): void
    {
        $ids = [];
        foreach ($invoices as $invoice) { $ids[] = $invoice->id; $this->paymentCache[$invoice->id] = []; }
        $this->paymentsReady ??= Schema::hasTable('invoice_payments');
        if (!$this->paymentsReady || !$ids) return;
        foreach (DB::table('invoice_payments')->whereIn('invoice_id',$ids)->orderByDesc('payment_date')->orderByDesc('id')->get() as $payment)
            $this->paymentCache[$payment->invoice_id][] = (array)$payment;
    }

    public function decorate(object $invoice): array
    {
        $data = (array) $invoice;
        if (!array_key_exists($invoice->id,$this->paymentCache)) $this->loadPayments([$invoice]);
        $payments = $this->paymentCache[$invoice->id];
        $paid = array_sum(array_map(fn($row) => InvoiceAmounts::cents($row['amount']), $payments));
        $legacyPaid = !$payments && $invoice->status === 'paid';
        $data['paid_amount'] = $legacyPaid ? $invoice->total : InvoiceAmounts::decimal($paid);
        $data['balance'] = $legacyPaid || $invoice->status === 'cancelled' ? '0.00' : InvoiceAmounts::decimal(max(0, InvoiceAmounts::cents($invoice->total) - $paid));
        if (!$payments && $invoice->status === 'partial') { $data['paid_amount'] = null; $data['balance'] = null; }
        $data['payments'] = $payments;
        $data['legacy_payment_history'] = !$payments && in_array($invoice->status, ['partial','paid'], true) && InvoiceAmounts::cents($invoice->total)>0;
        $data['overdue'] = !in_array($invoice->status, ['paid','cancelled','draft']) && $invoice->due_date && $invoice->due_date < now()->toDateString();
        return $data;
    }

    public function query()
    {
        return DB::table('invoices as i')->leftJoin('customers as c', 'c.id', '=', 'i.customer_id')
            ->select('i.*', 'c.name as customer_name', 'c.phone', 'c.email', 'c.address');
    }
}
