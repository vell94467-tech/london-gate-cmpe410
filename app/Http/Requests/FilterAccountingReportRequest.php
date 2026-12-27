<?php

namespace App\Http\Requests;

class FilterAccountingReportRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'reports';
    }

    public function rules(): array
    {
        return [
            'start' => 'nullable|date_format:Y-m-d',
            'end' => 'nullable|date_format:Y-m-d|after_or_equal:start',
            'account_id' => 'nullable|integer|exists:acct_accounts,id',
            'currency' => 'nullable|in:USD,IQD',
        ];
    }
}
