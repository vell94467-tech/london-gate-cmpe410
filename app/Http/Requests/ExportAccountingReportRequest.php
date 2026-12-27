<?php

namespace App\Http\Requests;

class ExportAccountingReportRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'reports';
    }

    public function rules(): array
    {
        return [
            'start' => 'required|date_format:Y-m-d',
            'end' => 'required|date_format:Y-m-d|after_or_equal:start',
            'currency' => 'required|in:USD,IQD',
        ];
    }
}
