<?php

namespace App\Http\Requests;

class MoveBannerRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'settings';
    }

    public function rules(): array
    {
        return ['direction' => 'required|in:up,down'];
    }
}
