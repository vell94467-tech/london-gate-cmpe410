<?php

namespace App\Http\Requests;

class SavePaymentRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'payments';
    }

    public function rules(): array
    {
        return [
            'kind' => 'required|in:customer_receipt,supplier_payment,customer_refund,supplier_refund,customer_apply,supplier_apply',
            'party_id' => 'required|integer|exists:acct_parties,id',
            'currency' => 'required|in:USD,IQD',
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'notes' => 'nullable|string|max:5000',
            'parts' => 'present|array|max:10',
            'parts.*' => 'required|array:account_id,amount',
            'parts.*.account_id' => 'required|integer|exists:acct_accounts,id',
            'parts.*.amount' => 'required|decimal:0,2|gt:0|max:9999999999.99',
            'allocations' => 'present|array|max:100',
            'allocations.*' => 'required|array:document_id,amount',
            'allocations.*.document_id' => 'required|integer|exists:acct_documents,id',
            'allocations.*.amount' => 'required|decimal:0,2|gt:0|max:9999999999.99',
        ];
    }
}
