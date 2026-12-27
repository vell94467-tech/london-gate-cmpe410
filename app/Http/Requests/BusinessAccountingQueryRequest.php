<?php

namespace App\Http\Requests;

use App\Accounting\Access;
use Illuminate\Foundation\Http\FormRequest;

class BusinessAccountingQueryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = match ($this->route()->getName()) {
            'books.payments.create' => 'payments',
            'books.journals.index' => 'journals',
            default => 'read',
        };

        return in_array($permission, Access::permissions($this->user()), true);
    }

    public function rules(): array
    {
        $currency = ['currency' => 'nullable|in:USD,IQD'];

        return match ($this->route()->getName()) {
            'books.documents.create' => $currency + ['kind' => 'nullable|in:invoice,quotation,bill,expense,credit_note,purchase_return'],
            'books.parties.index', 'books.aging' => $currency + ['kind' => 'nullable|in:customer,supplier'],
            'books.payments.create' => $currency + ['kind' => 'nullable|in:customer_receipt,supplier_payment,customer_refund,supplier_refund,customer_apply,supplier_apply'],
            'books.documents.print' => ['copy' => 'nullable|in:customer,company'],
            default => $currency,
        };
    }
}
