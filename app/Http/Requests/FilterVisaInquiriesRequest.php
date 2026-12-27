<?php

namespace App\Http\Requests;

class FilterVisaInquiriesRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'inquiries';
    }

    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:new,contacted,closed',
        ];
    }
}
