<?php

namespace App\Http\Requests;

class SaveLedgerAccountRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'settings';
    }

    public function rules(): array
    {
        return [
            'code' => 'required|alpha_dash|max:25',
            'name' => 'required|string|max:150',
            'type' => 'required|in:asset,liability,equity,revenue,cost_of_sales,expense',
            'category' => 'required|in:cash,bank,general',
            'currency' => 'required|in:USD,IQD',
        ];
    }
}
