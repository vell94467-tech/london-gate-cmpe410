<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FilterLegacyInvoicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->routeIs('studio.*')) {
            abort_unless(app()->isLocal(), 404);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:100',
            'status' => $this->routeIs('studio.invoices')
                ? 'nullable|string|max:30'
                : 'nullable|in:draft,unpaid,partial,paid,cancelled,overdue',
            'currency' => 'nullable|in:USD,IQD',
        ];
    }
}
