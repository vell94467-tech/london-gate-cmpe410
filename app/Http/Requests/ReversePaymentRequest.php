<?php

namespace App\Http\Requests;

class ReversePaymentRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'refunds';
    }

    public function rules(): array
    {
        return [
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'reason' => 'required|string|min:5|max:2000',
        ];
    }
}
