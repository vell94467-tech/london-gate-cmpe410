<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class TrackApplicationRequest extends FormRequest
{
    private ?string $referenceError = null;

    public function rules(): array
    {
        return ['ref' => 'nullable|string|max:50'];
    }

    public function validationData(): array
    {
        return $this->query();
    }

    public function messages(): array
    {
        return [
            'ref.string' => 'Enter a reference number of up to 50 characters.',
            'ref.max' => 'Enter a reference number of up to 50 characters.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        // Stay on the public GET form so its error is shown alongside the field.
        $this->referenceError = $validator->errors()->first('ref');
    }

    public function reference(): string
    {
        return $this->referenceError === null ? ($this->validated('ref') ?? '') : '';
    }

    public function referenceError(): ?string
    {
        return $this->referenceError;
    }
}
