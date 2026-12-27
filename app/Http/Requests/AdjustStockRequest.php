<?php

namespace App\Http\Requests;

class AdjustStockRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'inventory';
    }

    public function rules(): array
    {
        return [
            'item_id' => 'required|integer|exists:acct_items,id',
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'quantity' => 'required|integer|min:-1000000|max:1000000',
            'unit_cost' => 'required|decimal:0,2|min:0|max:9999999999.99',
            'reason' => 'required|string|min:5|max:2000',
        ];
    }
}
