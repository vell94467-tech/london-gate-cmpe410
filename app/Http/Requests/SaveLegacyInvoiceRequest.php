<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveLegacyInvoiceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => 'required|integer|exists:customers,id',
            'invoice_date' => 'required|date_format:Y-m-d',
            'due_date' => 'nullable|date_format:Y-m-d|after_or_equal:invoice_date',
            'currency' => 'required|in:USD,IQD',
            'status' => 'required|in:draft,unpaid',
            'discount' => 'required|decimal:0,2|min:0|max:9999999999.99',
            'notes' => 'nullable|string|max:5000',
            'items' => 'required|array|min:1|max:100',
            'items.*' => 'required|array:description,quantity,unit_price',
            'items.*.description' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1|max:1000000',
            'items.*.unit_price' => 'required|decimal:0,2|min:0|max:9999999999.99',
        ];
    }
}
