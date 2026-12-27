<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyBookingPaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'service_type' => 'required|in:ticket,visa,hotel',
            'service_id' => 'required|integer|min:1',
            'status' => 'required|in:paid,partial,unpaid',
        ];
    }
}
