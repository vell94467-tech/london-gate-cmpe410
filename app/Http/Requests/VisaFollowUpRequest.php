<?php

namespace App\Http\Requests;

use App\Accounting\Access;
use Illuminate\Foundation\Http\FormRequest;

class VisaFollowUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array('inquiries', Access::permissions($this->user()), true);
    }

    public function rules(): array
    {
        return [
            'follow_up_status' => 'required|in:new,contacted,closed',
            'follow_up_notes' => 'nullable|string|max:5000',
        ];
    }
}
