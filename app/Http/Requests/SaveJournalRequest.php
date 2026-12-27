<?php

namespace App\Http\Requests;

class SaveJournalRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'journals';
    }

    public function rules(): array
    {
        return [
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'currency' => 'required|in:USD,IQD',
            'description' => 'required|string|min:5|max:2000',
            'lines' => 'required|array|min:2|max:100',
            'lines.*' => 'array:account_id,party_id,debit,credit',
            'lines.*.account_id' => 'required|integer|exists:acct_accounts,id',
            'lines.*.party_id' => 'nullable|integer|exists:acct_parties,id',
            'lines.*.debit' => 'required|decimal:0,2|min:0|max:9999999999.99',
            'lines.*.credit' => 'required|decimal:0,2|min:0|max:9999999999.99',
        ];
    }
}
