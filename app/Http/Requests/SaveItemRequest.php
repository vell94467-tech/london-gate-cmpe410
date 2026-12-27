<?php

namespace App\Http\Requests;

class SaveItemRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'inventory';
    }

    public function rules(): array
    {
        return [
            'id' => 'nullable|integer|exists:acct_items,id',
            'sku' => 'required|string|max:60',
            'name' => 'required|string|max:150',
            'kind' => 'required|in:product,service',
            'currency' => 'required|in:USD,IQD',
            'sale_price' => 'required|decimal:0,2|min:0|max:9999999999.99',
            'reorder_level' => 'required|integer|min:0|max:1000000',
        ];
    }
}
