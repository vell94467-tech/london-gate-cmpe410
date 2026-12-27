<?php

namespace App\Http\Requests;

use App\Accounting\Access;
use Illuminate\Foundation\Http\FormRequest;

abstract class StaffFormRequest extends FormRequest
{
    abstract protected function permission(): string;

    public function authorize(): bool
    {
        return in_array($this->permission(), Access::permissions($this->user()), true);
    }
}
