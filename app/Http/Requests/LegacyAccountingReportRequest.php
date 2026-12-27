<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LegacyAccountingReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->routeIs('studio.accounting*')) {
            abort_unless(app()->isLocal(), 404);
        }

        return true;
    }

    public function rules(): array
    {
        $presence = $this->routeIs('legacy.accounting.export') ? 'required' : 'nullable';

        return [
            'month' => $presence.'|date_format:Y-m',
            'currency' => $presence.'|in:USD,IQD',
        ];
    }
}
