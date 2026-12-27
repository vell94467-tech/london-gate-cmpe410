<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FilterFinanceEntriesRequest extends FormRequest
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
            'currency' => 'nullable|in:USD,IQD',
            'month' => 'nullable|date_format:Y-m',
            'search' => 'nullable|string|max:100',
        ];
    }
}
