<?php

namespace App\Http\Requests;

class SaveVisaCatalogueEntryRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'purchase';
    }

    public function rules(): array
    {
        return [
            'id' => 'required|string|max:80|regex:/^[a-zA-Z0-9_-]+$/',
            'original_id' => 'nullable|string|max:80',
            'flag' => 'nullable|string|max:20',
            'name' => 'required|string|max:150',
            'g' => 'required|in:gulf,schengen,europe,uk,americas,asia,africa,pacific',
            'type' => 'required|string|max:150',
            'price' => 'required|string|max:50',
            'coPrice' => 'required|string|max:50',
            'proc' => 'nullable|string|max:100',
            'val' => 'nullable|string|max:100',
            'stay' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:1000',
            'docs' => 'present|array|max:30',
            'docs.*' => 'string|max:200',
        ];
    }
}
