<?php

namespace App\Http\Requests;

class SavePartyRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'parties';
    }

    public function rules(): array
    {
        return [
            'id' => 'nullable|integer|exists:acct_parties,id',
            'kind' => 'required|in:customer,supplier',
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:3000',
            'email' => 'nullable|email|max:100',
            'notes' => 'nullable|string|max:5000',
        ];
    }
}
