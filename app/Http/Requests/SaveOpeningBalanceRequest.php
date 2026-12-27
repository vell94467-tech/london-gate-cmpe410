<?php

namespace App\Http\Requests;

class SaveOpeningBalanceRequest extends StaffFormRequest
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
            'amount' => 'required|decimal:0,2|gt:0|max:9999999999.99',
            'direction' => 'required|in:debt,deposit',
            'reason' => 'required|string|min:5|max:2000',
        ];
    }
}
