<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeLegacyInvoiceStateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'invoice_id' => 'required|integer|exists:invoices,id',
            'action' => 'required|in:issue,cancel',
        ];
    }
}
