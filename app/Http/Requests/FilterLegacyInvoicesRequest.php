<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FilterLegacyInvoicesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:draft,unpaid,partial,paid,cancelled,overdue',
            'currency' => 'nullable|in:USD,IQD',
        ];
    }
}
