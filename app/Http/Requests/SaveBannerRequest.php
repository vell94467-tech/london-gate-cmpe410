<?php

namespace App\Http\Requests;

class SaveBannerRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'settings';
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'alt_text' => 'required|string|max:255',
            'is_active' => 'required|boolean',
            'image' => ($this->routeIs('books.banners.store') ? 'required' : 'nullable')
                .'|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:min_width=800,min_height=400,max_width=10000,max_height=10000',
        ];
    }
}
