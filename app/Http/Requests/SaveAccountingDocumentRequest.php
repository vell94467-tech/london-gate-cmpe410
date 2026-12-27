<?php

namespace App\Http\Requests;

class SaveAccountingDocumentRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        $kind = $this->input('kind', 'invoice');

        return match ($kind) {
            'bill', 'expense', 'purchase_return' => 'purchase',
            'credit_note' => 'refunds',
            default => 'sales',
        };
    }

    public function rules(): array
    {
        return [
            'id' => 'nullable|integer|exists:acct_documents,id',
            'kind' => 'required|in:invoice,quotation,bill,expense,credit_note,purchase_return',
            'party_id' => 'nullable|integer|exists:acct_parties,id',
            'source_id' => 'nullable|integer|exists:acct_documents,id',
            'date' => 'required|date_format:Y-m-d',
            'due_date' => 'nullable|date_format:Y-m-d|after_or_equal:date',
            'currency' => 'required|in:USD,IQD',
            'discount' => 'required|decimal:0,2|min:0|max:9999999999.99',
            'notes' => 'nullable|string|max:5000',
            'lines' => 'required|array|min:1|max:100',
            'lines.*' => 'required|array:item_id,source_line_id,description,quantity,unit_price,tax_rate',
            'lines.*.item_id' => 'nullable|integer|exists:acct_items,id',
            'lines.*.source_line_id' => 'nullable|integer|exists:acct_document_lines,id',
            'lines.*.description' => 'required|string|max:255',
            'lines.*.quantity' => 'required|integer|min:1|max:1000000',
            'lines.*.unit_price' => 'required|decimal:0,2|min:0|max:9999999999.99',
            'lines.*.tax_rate' => 'required|decimal:0,2|min:0|max:100',
            'installments' => 'nullable|array|max:100',
            'installments.*' => 'array:due_date,amount',
            'installments.*.due_date' => 'required|date_format:Y-m-d',
            'installments.*.amount' => 'required|decimal:0,2|gt:0|max:9999999999.99',
        ];
    }
}
