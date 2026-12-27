<?php

namespace App\Http\Requests;

class SaveAccountingSettingsRequest extends StaffFormRequest
{
    protected function permission(): string
    {
        return 'settings';
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:150',
            'address' => 'nullable|string|max:3000',
            'phone' => 'nullable|string|max:50',
            'invoice_footer' => 'nullable|string|max:3000',
            'locale' => 'required|in:en,ckb,ar',
            'business_type' => 'required|in:products,services,both',
            'inventory_enabled' => 'required|boolean',
            'financial_year_month' => 'required|integer|min:1|max:12',
            'number_prefix' => 'required|alpha_dash|max:12',
            'default_tax_rate' => 'required|decimal:0,2|min:0|max:100',
            'payment_terms_days' => 'required|integer|min:0|max:3650',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ];
    }
}
