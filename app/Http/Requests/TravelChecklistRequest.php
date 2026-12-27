<?php

namespace App\Http\Requests;

use App\Accounting\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TravelChecklistRequest extends FormRequest
{
    public const DESTINATIONS = ['France', 'Germany', 'Italy', 'Türkiye', 'United Arab Emirates', 'United Kingdom'];
    public const PURPOSES = ['Tourism', 'Business', 'Family visit'];

    public function authorize(): bool
    {
        return in_array('inquiries', Access::permissions($this->user()), true);
    }

    public function rules(): array
    {
        return [
            'destination' => ['required', Rule::in(self::DESTINATIONS)],
            'purpose' => ['required', Rule::in(self::PURPOSES)],
        ];
    }
}
