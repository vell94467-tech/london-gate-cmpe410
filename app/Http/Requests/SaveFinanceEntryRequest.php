<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveFinanceEntryRequest extends FormRequest
{
    public function rules(): array
    {
        $common = [
            'amount' => 'required|decimal:0,2|gt:0|max:9999999999.99',
            'currency' => 'required|in:USD,IQD',
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'notes' => 'nullable|string|max:5000',
        ];

        if ($this->route('kind') === 'expense') {
            return $common + [
                'category' => 'required|in:rent,salary,marketing,office,utilities,other',
                'description' => 'required|string|max:255',
            ];
        }

        return $common + [
            'service_type' => 'required|in:ticket,visa,hotel',
            'service_id' => 'required|integer|min:1',
            'payment_method' => 'required|in:cash,bank,transfer,other',
        ];
    }
}
