<?php

namespace App\Http\Requests;

class ClosePeriodRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'journals';
    }

    public function rules(): array
    {
        return [
            'start' => 'required|date_format:Y-m-d',
            'end' => 'required|date_format:Y-m-d|after_or_equal:start|before_or_equal:today',
            'reason' => 'required|string|min:5|max:2000',
        ];
    }
}
