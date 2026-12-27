<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;

class RecordLegacyInvoicePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless(Schema::hasTable('invoice_payments'), 503, 'Run the database migrations to enable invoice payment history.');

        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => 'required|integer|exists:invoices,id',
            'amount' => 'required|decimal:0,2|gt:0|max:9999999999.99',
            'currency' => 'required|in:USD,IQD',
            'payment_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'payment_method' => 'required|in:cash,bank_transfer,card,other',
            'reference' => 'nullable|string|max:150',
        ];
    }
}
