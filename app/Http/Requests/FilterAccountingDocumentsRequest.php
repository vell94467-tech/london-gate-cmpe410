<?php

namespace App\Http\Requests;

class FilterAccountingDocumentsRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'read';
    }

    public function rules(): array
    {
        return [
            'kind' => 'nullable|in:invoice,quotation,bill,expense,credit_note,purchase_return',
            'status' => 'nullable|in:draft,posted,reversed',
            'search' => 'nullable|string|max:100',
            'currency' => 'nullable|in:USD,IQD',
        ];
    }
}
