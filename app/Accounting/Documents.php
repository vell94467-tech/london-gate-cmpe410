<?php

namespace App\Accounting;

use Illuminate\Support\Facades\DB;

class Documents
{
    public function __construct(private Ledger $ledger) {}

    public function balance(int $id): int
    {
        $doc = DB::table('acct_documents')->find($id);
        if (! $doc || $doc->status !== 'posted' || in_array($doc->kind, ['expense', 'quotation'])) {
            return 0;
        }
        $paid = DB::table('acct_allocations as a')->join('acct_payments as p', 'p.id', '=', 'a.payment_id')->where('p.status', 'posted')->where('a.document_id', $id)->sum('a.amount');
        $creditField = in_array($doc->kind, ['credit_note', 'purchase_return']) ? 'credit_id' : 'document_id';
        $credits = DB::table('acct_credit_allocations as a')->join('acct_documents as c', 'c.id', '=', 'a.credit_id')->where('c.status', 'posted')->where('a.'.$creditField, $id)->sum('a.amount');

        return max(0, (int) $doc->total - (int) $paid - (int) $credits);
    }

    public function decorate(object $doc): array
    {
        $balance = $this->balance($doc->id);

        return (array) $doc + ['balance' => $balance, 'payment_status' => $doc->status !== 'posted' ? 'unpaid' : ($balance === 0 ? 'paid' : ($balance < (int) $doc->total ? 'partially_paid' : 'unpaid')),
            'overdue' => $doc->status === 'posted' && $balance > 0 && $doc->due_date && $doc->due_date < now()->toDateString()];
    }

    public function returnLines(int $id)
    {
        $returned = DB::table('acct_document_lines as l')->join('acct_documents as d', 'd.id', '=', 'l.document_id')->where('d.status', 'posted')->where('d.source_id', $id)->whereIn('d.kind', ['credit_note', 'purchase_return'])
            ->selectRaw('l.source_line_id, SUM(l.quantity) as quantity, SUM(l.net) as net, SUM(l.tax) as tax')->groupBy('l.source_line_id')->get()->keyBy('source_line_id');

        return DB::table('acct_document_lines')->where('document_id', $id)->get()->map(function ($line) use ($returned) {
            $prior = $returned->get($line->id);
            $line->remaining_quantity = (int) $line->quantity - (int) ($prior?->quantity ?? 0);
            $line->returned_net = (int) ($prior?->net ?? 0);
            $line->returned_tax = (int) ($prior?->tax ?? 0);

            return $line;
        });
    }

    public function save(array $data, int $actor, ?int $id = null): int
    {
        return DB::transaction(function () use ($data, $actor, $id) {
            $company = DB::table('acct_company')->where('id', 1)->lockForUpdate()->first();
            $existing = $id ? DB::table('acct_documents')->where('id', $id)->lockForUpdate()->first() : null;
            if ($id && (! $existing || $existing->status !== 'draft')) {
                Money::fail('document', 'Only drafts can be edited.');
            }
            $kind = $data['kind'];
            $source = ! empty($data['source_id']) ? DB::table('acct_documents')->find($data['source_id']) : null;
            if ($kind !== 'expense') {
                $party = DB::table('acct_parties')->find($data['party_id'] ?? null);
                $expected = in_array($kind, ['invoice', 'quotation', 'credit_note']) ? 'customer' : 'supplier';
                if (! $party || $party->kind !== $expected) {
                    Money::fail('party_id', 'Choose a matching customer or supplier.');
                }
            }
            if (in_array($kind, ['credit_note', 'purchase_return'])) {
                if ($source && str_contains($source->number, '-OB-')) {
                    Money::fail('source_id', 'Reverse an opening balance through its journal instead of creating a sales return.');
                }
                if (! $source || $source->status !== 'posted' || $source->kind !== ($kind === 'credit_note' ? 'invoice' : 'bill') || $source->party_id !== (int) $data['party_id'] || $source->currency !== $data['currency']) {
                    Money::fail('source_id', 'A return must reference a posted document for this party and currency.');
                }
            } elseif ($source && ($kind !== 'invoice' || $source->kind !== 'quotation' || $source->party_id !== (int) $data['party_id'] || $source->currency !== $data['currency'])) {
                Money::fail('source_id', 'Only a matching quotation can be converted into an invoice.');
            }
            $lines = [];
            $subtotal = 0;
            $returnDiscount = 0;
            $isReturn = in_array($kind, ['credit_note', 'purchase_return']);
            if ($isReturn && mb_strlen(trim($data['notes'] ?? '')) < 5) {
                Money::fail('notes', 'Enter the reason for this credit note or purchase return.');
            }
            $seenSources = [];
            foreach ($data['lines'] as $input) {
                $item = ! empty($input['item_id']) ? DB::table('acct_items')->find($input['item_id']) : null;
                if ($item && (! $item->active || $item->currency !== $data['currency'])) {
                    Money::fail('lines', 'Item currency must match the document.');
                }
                $lineKind = $item?->kind ?? 'service';
                if ($kind === 'expense' && $lineKind === 'product') {
                    Money::fail('lines', 'Use a purchase bill for inventory products.');
                }
                if ($lineKind === 'product' && ! $company->inventory_enabled) {
                    Money::fail('lines', 'Enable inventory in company settings before using products.');
                }
                $quantity = (int) $input['quantity'];
                $price = Money::cents($input['unit_price']);
                $net = Money::limit($quantity * $price);
                $taxBps = Money::cents($input['tax_rate'] ?? 0);
                $sourceLineId = in_array($kind, ['credit_note', 'purchase_return']) ? ($input['source_line_id'] ?? null) : null;
                if (in_array($kind, ['credit_note', 'purchase_return'])) {
                    $original = DB::table('acct_document_lines')->where('document_id', $source->id)->where('id', $sourceLineId)->first();
                    if (! $original || in_array($original->id, $seenSources)) {
                        Money::fail('lines', 'Select each original invoice or bill line only once.');
                    }
                    $seenSources[] = $original->id;
                    $already = DB::table('acct_document_lines as l')->join('acct_documents as d', 'd.id', '=', 'l.document_id')->where('d.status', 'posted')->where('l.source_line_id', $original->id)->sum('l.quantity');
                    if ($quantity > $original->quantity - $already) {
                        Money::fail('lines', 'The return quantity exceeds the original quantity remaining.');
                    }
                    $price = (int) $original->unit_price;
                    $taxBps = (int) $original->tax_bps;
                    $lineKind = $original->kind;
                    $item = $original->item_id ? DB::table('acct_items')->find($original->item_id) : null;
                    $creditedNet = DB::table('acct_document_lines as l')->join('acct_documents as d', 'd.id', '=', 'l.document_id')->where('d.status', 'posted')->where('l.source_line_id', $original->id)->sum('l.net');
                    $net = $quantity === $original->quantity - (int) $already ? (int) $original->net - (int) $creditedNet : intdiv((int) $original->net * $quantity, (int) $original->quantity);
                }
                $gross = Money::limit($quantity * $price);
                $subtotal = Money::limit($subtotal + ($isReturn ? $gross : $net));
                if ($isReturn) {
                    $returnDiscount = Money::limit($returnDiscount + $gross - $net);
                }
                $lines[] = ['item_id' => $item?->id, 'source_line_id' => $sourceLineId, 'description' => $input['description'], 'kind' => $lineKind,
                    'quantity' => $quantity, 'unit_price' => $price, 'net' => $net, 'tax_bps' => $taxBps, 'tax' => 0];
            }
            $discount = $isReturn ? $returnDiscount : Money::cents($data['discount'] ?? 0);
            if ($discount > $subtotal) {
                Money::fail('discount', 'Discount cannot exceed the subtotal.');
            }
            $discountLeft = $discount;
            $tax = 0;
            foreach ($lines as $index => &$line) {
                if (! $isReturn) {
                    $share = $index === count($lines) - 1 ? $discountLeft : Money::proportion($discount, $line['net'], $subtotal);
                    $discountLeft -= $share;
                    $line['net'] -= $share;
                }
                $line['tax'] = intdiv($line['net'] * $line['tax_bps'] + 5000, 10000);
                if (in_array($kind, ['credit_note', 'purchase_return'])) {
                    $original = DB::table('acct_document_lines')->find($line['source_line_id']);
                    $prior = DB::table('acct_document_lines as l')->join('acct_documents as d', 'd.id', '=', 'l.document_id')->where('d.status', 'posted')->where('l.source_line_id', $original->id);
                    $q = (int) (clone $prior)->sum('l.quantity');
                    $priorTax = (int) (clone $prior)->sum('l.tax');
                    $line['tax'] = $line['quantity'] === $original->quantity - $q ? (int) $original->tax - $priorTax : intdiv((int) $original->tax * $line['quantity'], (int) $original->quantity);
                }
                $tax = Money::limit($tax + $line['tax']);
            }
            unset($line);
            $total = Money::limit($subtotal - $discount + $tax);
            if (! $total) {
                Money::fail('lines', 'The document total must be greater than zero.');
            }
            $record = ['kind' => $kind, 'party_id' => $kind === 'expense' ? null : (int) $data['party_id'], 'source_id' => $source?->id, 'date' => $data['date'],
                'due_date' => $data['due_date'] ?? null, 'currency' => $data['currency'], 'notes' => $data['notes'] ?? null, 'subtotal' => $subtotal, 'discount' => $discount, 'tax' => $tax, 'total' => $total, 'updated_at' => now()];
            if ($id) {
                DB::table('acct_documents')->where('id', $id)->update($record);
                DB::table('acct_document_lines')->where('document_id', $id)->delete();
                DB::table('acct_installments')->where('document_id', $id)->delete();
            } else {
                $id = DB::table('acct_documents')->insertGetId($record + ['number' => $this->ledger->number(strtoupper(substr($kind, 0, 3)), $data['date']), 'status' => 'draft', 'created_by' => $actor, 'created_at' => now()]);
            }
            foreach ($lines as $line) {
                DB::table('acct_document_lines')->insert($line + ['document_id' => $id]);
            }
            $schedule = $data['installments'] ?? [];
            if ($schedule) {
                $sum = 0;
                foreach ($schedule as $entry) {
                    $amount = Money::cents($entry['amount']);
                    if (! $amount) {
                        Money::fail('installments', 'Installment amounts must be positive.');
                    }
                    if ($entry['due_date'] < $data['date']) {
                        Money::fail('installments', 'An installment cannot be due before the document date.');
                    }
                    $sum += $amount;
                    DB::table('acct_installments')->insert(['document_id' => $id, 'due_date' => $entry['due_date'], 'amount' => $amount]);
                }
                if ($sum !== $total) {
                    Money::fail('installments', 'Installment amounts must exactly equal the document total.');
                }
                DB::table('acct_documents')->where('id', $id)->update(['due_date' => min(array_column($schedule, 'due_date'))]);
            }
            $this->ledger->audit($actor, $existing ? 'edit_draft' : 'create_draft', 'document', $id, $isReturn ? $data['notes'] : 'Document saved');

            return $id;
        });
    }

    public function post(int $id, int $actor, ?int $cashAccount = null): void
    {
        DB::transaction(function () use ($id, $actor, $cashAccount) {
            DB::table('acct_company')->where('id', 1)->lockForUpdate()->first();
            $doc = DB::table('acct_documents')->where('id', $id)->lockForUpdate()->first();
            if (! $doc || $doc->status !== 'draft') {
                Money::fail('document', 'Only a draft can be posted.');
            }
            if ($doc->kind === 'quotation') {
                Money::fail('document', 'Quotations do not post to the ledger. Convert this quotation to an invoice.');
            }
            $company = $this->ledger->lock($doc->date);
            if ($doc->source_id && $doc->kind === 'invoice' && DB::table('acct_documents')->where('source_id', $doc->source_id)->where('kind', 'invoice')->where('status', 'posted')->exists()) {
                Money::fail('source_id', 'This quotation has already been invoiced.');
            }
            $lines = [];
            $items = DB::table('acct_document_lines')->where('document_id', $id)->orderBy('id')->get();
            $sale = in_array($doc->kind, ['invoice', 'credit_note']);
            $return = in_array($doc->kind, ['credit_note', 'purchase_return']);
            if ($return) {
                $source = DB::table('acct_documents')->where('id', $doc->source_id)->lockForUpdate()->first();
                if (! $source || $source->status !== 'posted') {
                    Money::fail('source_id', 'The original document must still be posted.');
                }
            }
            $c = $doc->currency;
            $party = $doc->party_id;
            if ($doc->kind === 'expense') {
                $cash = DB::table('acct_accounts')->find($cashAccount);
                if (! $cash || ! in_array($cash->category, ['cash', 'bank']) || $cash->currency !== $c || ! $cash->active) {
                    Money::fail('account_id', 'Choose the actual cash or bank account paying this expense.');
                }
                $lines[] = ['account_id' => $cashAccount, 'credit' => (int) $doc->total];
            } elseif ($sale) {
                $lines[] = $this->ledger->line('receivable', $c, $return ? 0 : (int) $doc->total, $return ? (int) $doc->total : 0, $party);
            } else {
                $lines[] = $this->ledger->line('payable', $c, $return ? (int) $doc->total : 0, $return ? 0 : (int) $doc->total, $party);
            }
            foreach ($items as $line) {
                $cost = 0;
                if ($return) {
                    $original = DB::table('acct_document_lines')->find($line->source_line_id);
                    $q = DB::table('acct_document_lines as l')->join('acct_documents as d', 'd.id', '=', 'l.document_id')->where('d.status', 'posted')->where('l.source_line_id', $original->id)->sum('l.quantity');
                    if ($line->quantity > $original->quantity - $q) {
                        Money::fail('lines', 'Another return has already consumed this quantity.');
                    }
                    $prior = DB::table('acct_document_lines as l')->join('acct_documents as d', 'd.id', '=', 'l.document_id')->where('d.status', 'posted')->where('l.source_line_id', $original->id);
                    $expectedNet = $line->quantity === $original->quantity - (int) $q ? (int) $original->net - (int) (clone $prior)->sum('l.net') : intdiv((int) $original->net * $line->quantity, (int) $original->quantity);
                    $expectedTax = $line->quantity === $original->quantity - (int) $q ? (int) $original->tax - (int) (clone $prior)->sum('l.tax') : intdiv((int) $original->tax * $line->quantity, (int) $original->quantity);
                    if ((int) $line->net !== $expectedNet || (int) $line->tax !== $expectedTax) {
                        Money::fail('lines', 'Other returns changed the remaining amount. Edit and save this draft again before posting.');
                    }
                }
                if ($line->kind === 'product') {
                    if (! $company->inventory_enabled) {
                        Money::fail('inventory', 'Inventory must be enabled to post this document.');
                    }
                    $item = DB::table('acct_items')->where('id', $line->item_id)->lockForUpdate()->first();
                    $incoming = $doc->kind === 'bill' || $doc->kind === 'credit_note';
                    if ($incoming) {
                        if ($doc->kind === 'bill') {
                            $cost = (int) $line->net;
                        } else {
                            $original = DB::table('acct_document_lines')->find($line->source_line_id);
                            $prior = DB::table('acct_document_lines as l')->join('acct_documents as d', 'd.id', '=', 'l.document_id')->where('d.status', 'posted')->where('l.source_line_id', $original->id);
                            $quantityReturned = (int) (clone $prior)->sum('l.quantity');
                            $costReturned = (int) (clone $prior)->sum('l.cost');
                            $cost = $line->quantity === $original->quantity - $quantityReturned ? (int) $original->cost - $costReturned : intdiv((int) $original->cost * $line->quantity, (int) $original->quantity);
                        }
                    } else {
                        if ($line->quantity > $item->on_hand) {
                            Money::fail('inventory', 'Insufficient stock for '.$item->name.'.');
                        }
                        $cost = $line->quantity === $item->on_hand ? (int) $item->stock_value : intdiv((int) $item->stock_value * $line->quantity, (int) $item->on_hand);
                    }
                    $this->move($item, $incoming ? $line->quantity : -$line->quantity, $incoming ? $cost : -$cost, $doc->date, $doc->number, $actor, $id, $line->id);
                    DB::table('acct_document_lines')->where('id', $line->id)->update(['cost' => $cost]);
                    if ($sale) {
                        $lines[] = $this->ledger->line('cogs', $c, $return ? 0 : $cost, $return ? $cost : 0);
                        $lines[] = $this->ledger->line('inventory', $c, $return ? $cost : 0, $return ? 0 : $cost);
                    } elseif ($return) {
                        $lines[] = $this->ledger->line('inventory', $c, 0, $cost);
                        $variance = $cost - (int) $line->net;
                        $lines[] = $this->ledger->line('inventory_variance', $c, max($variance, 0), max(-$variance, 0));
                    }
                }
                if ($sale) {
                    $lines[] = $this->ledger->line($line->kind === 'product' ? 'product_sales' : 'service_sales', $c, $return ? (int) $line->net : 0, $return ? 0 : (int) $line->net);
                } elseif (! $return || $line->kind !== 'product') {
                    $category = $doc->kind === 'expense' ? 'operating' : ($line->kind === 'product' ? 'inventory' : 'purchases');
                    $lines[] = $this->ledger->line($category, $c, $return ? 0 : (int) $line->net, $return ? (int) $line->net : 0);
                }
            }
            if ($doc->tax) {
                $lines[] = $this->ledger->line($sale ? 'output_tax' : 'input_tax', $c, ($sale === $return) ? (int) $doc->tax : 0, ($sale !== $return) ? (int) $doc->tax : 0);
            }
            $journal = $this->ledger->post($doc->date, $c, 'document', $id, $doc->number, $lines, $actor);
            $partySnapshot = $party ? (array) DB::table('acct_parties')->find($party) : null;
            DB::table('acct_documents')->where('id', $id)->update(['status' => 'posted', 'journal_id' => $journal, 'posted_by' => $actor, 'posted_at' => now(),
                'snapshot' => json_encode(['company' => (array) $company, 'party' => $partySnapshot], JSON_UNESCAPED_UNICODE)]);
            DB::table('acct_stock_movements')->where('document_id', $id)->update(['journal_id' => $journal]);
            if ($return) {
                $offset = min($this->balance($doc->source_id), (int) $doc->total);
                if ($offset) {
                    DB::table('acct_credit_allocations')->insert(['credit_id' => $id, 'document_id' => $doc->source_id, 'amount' => $offset, 'created_by' => $actor]);
                }
            }
            $this->ledger->audit($actor, 'post', 'document', $id, $return ? $doc->notes : 'Document posted', ['journal_id' => $journal]);
        });
    }

    private function move(object $item, int $quantity, int $value, string $date, string $reason, int $actor, ?int $document = null, ?int $line = null, ?int $journal = null): void
    {
        $q = (int) $item->on_hand + $quantity;
        $v = (int) $item->stock_value + $value;
        if ($q < 0 || $v < 0 || (! $q && $v)) {
            Money::fail('inventory', 'This stock movement would produce an invalid inventory balance.');
        }
        Money::limit($v);
        DB::table('acct_items')->where('id', $item->id)->update(['on_hand' => $q, 'stock_value' => $v, 'updated_at' => now()]);
        DB::table('acct_stock_movements')->insert(['item_id' => $item->id, 'quantity' => $quantity, 'value' => $value, 'date' => $date, 'reason' => $reason, 'created_by' => $actor, 'document_id' => $document, 'line_id' => $line, 'journal_id' => $journal]);
    }

    public function adjustStock(array $data, int $actor): void
    {
        DB::transaction(function () use ($data, $actor) {
            $company = $this->ledger->lock($data['date']);
            if (! $company->inventory_enabled) {
                Money::fail('inventory', 'Enable inventory first.');
            }
            $item = DB::table('acct_items')->where('id', $data['item_id'])->lockForUpdate()->first();
            if (! $item || $item->kind !== 'product') {
                Money::fail('item_id', 'Choose an inventory product.');
            }
            $quantity = (int) $data['quantity'];
            if (! $quantity) {
                Money::fail('quantity', 'Enter a non-zero stock adjustment.');
            }
            if ($quantity > 0) {
                $value = Money::limit(Money::cents($data['unit_cost']) * $quantity);
            } else {
                if (-$quantity > $item->on_hand) {
                    Money::fail('quantity', 'The adjustment exceeds stock on hand.');
                }
                $value = -$quantity === $item->on_hand ? -(int) $item->stock_value : -intdiv((int) $item->stock_value * (-$quantity), (int) $item->on_hand);
            }
            if (! $value) {
                Money::fail('unit_cost', 'Stock adjustments must carry a positive cost.');
            }
            $lines = [$this->ledger->line('inventory', $item->currency, max($value, 0), max(-$value, 0)),
                $this->ledger->line('inventory_variance', $item->currency, max(-$value, 0), max($value, 0))];
            $journal = $this->ledger->post($data['date'], $item->currency, 'stock_adjustment', $item->id, $data['reason'], $lines, $actor);
            $this->move($item, $quantity, $value, $data['date'], $data['reason'], $actor, null, null, $journal);
        });
    }

    public function reverse(int $id, string $date, string $reason, int $actor): void
    {
        DB::transaction(function () use ($id, $date, $reason, $actor) {
            $this->ledger->lock($date);
            $doc = DB::table('acct_documents')->where('id', $id)->lockForUpdate()->first();
            if (! $doc || $doc->status !== 'posted') {
                Money::fail('document', 'Only posted documents can be reversed.');
            }
            $payments = DB::table('acct_allocations as a')->join('acct_payments as p', 'p.id', '=', 'a.payment_id')->where('p.status', 'posted')->where('a.document_id', $id)->exists();
            $dependent = DB::table('acct_documents')->where('source_id', $id)->where('status', 'posted')->exists();
            $creditAllocations = DB::table('acct_credit_allocations as a')->join('acct_documents as c', 'c.id', '=', 'a.credit_id')->where('c.status', 'posted')->where('a.document_id', $id)->exists();
            if ($payments || $dependent || $creditAllocations) {
                Money::fail('reason', 'This document has settlements or linked returns. Use a credit note or reverse the dependent transaction first.');
            }
            $journal = $this->ledger->reverse($doc->journal_id, $date, $reason, $actor);
            foreach (DB::table('acct_stock_movements')->where('document_id', $id)->get() as $movement) {
                $item = DB::table('acct_items')->where('id', $movement->item_id)->lockForUpdate()->first();
                $this->move($item, -$movement->quantity, -$movement->value, $date, $reason, $actor, null, $movement->line_id, $journal);
            }
            DB::table('acct_documents')->where('id', $id)->update(['status' => 'reversed', 'reversal_journal_id' => $journal, 'reversal_reason' => $reason]);
            $this->ledger->audit($actor, 'reverse', 'document', $id, $reason, ['journal_id' => $journal]);
        });
    }

    public function allocateCredit(int $creditId, int $documentId, int $amount, int $actor): void
    {
        DB::transaction(function () use ($creditId, $documentId, $amount, $actor) {
            $this->ledger->lock(now()->toDateString());
            $credit = DB::table('acct_documents')->where('id', $creditId)->lockForUpdate()->first();
            $doc = DB::table('acct_documents')->where('id', $documentId)->lockForUpdate()->first();
            if (! $credit || ! $doc || ! in_array($credit->kind, ['credit_note', 'purchase_return']) || $doc->kind !== ($credit->kind === 'credit_note' ? 'invoice' : 'bill') || $credit->party_id !== $doc->party_id || $credit->currency !== $doc->currency || ! $amount || $amount > $this->balance($creditId) || $amount > $this->balance($documentId)) {
                Money::fail('amount', 'The credit must match the party, currency, and available document balances.');
            }
            DB::table('acct_credit_allocations')->insert(['credit_id' => $creditId, 'document_id' => $documentId, 'amount' => $amount, 'created_by' => $actor]);
            $this->ledger->audit($actor, 'allocate_credit', 'document', $creditId, 'Credit applied', ['document_id' => $documentId, 'amount' => $amount]);
        });
    }
}
