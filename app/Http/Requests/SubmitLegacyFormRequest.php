<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SubmitLegacyFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('form') !== 'visa-service' || $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $form = $this->route('form');
        $rules = match ($form) {
            'ticket' => [
                'date' => 'required|date_format:Y-m-d',
                'customer_id' => 'nullable|integer|exists:customers,id',
                'passenger_name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:50',
                'pnr' => 'nullable|string|max:100',
                'ticket_number' => 'nullable|string|max:100',
                'airline' => 'nullable|string|max:100',
                'route' => 'nullable|string|max:255',
                'travel_date' => 'nullable|date_format:Y-m-d',
                'currency' => 'nullable|in:USD,IQD',
                'amount_received' => 'nullable|numeric|between:0,9999999999.99',
                'customer_role' => 'nullable|in:customer,agent',
                'supplier_id' => 'nullable|integer|exists:suppliers,id',
                'notes' => 'nullable|string|max:5000',
                'sale_price' => 'nullable|numeric|between:0,9999999999.99',
                'cost_price' => 'nullable|numeric|between:0,9999999999.99',
            ],
            'hotel' => [
                'customer_id' => 'nullable|integer|exists:customers,id',
                'guest_name' => 'required|string|max:255',
                'hotel_name' => 'required|string|max:255',
                'confirmation_number' => 'nullable|string|max:100',
                'city' => 'required|string|max:100',
                'country' => 'required|string|max:100',
                'purchase_date' => 'required|date_format:Y-m-d',
                'check_in' => 'required|date_format:Y-m-d',
                'check_out' => 'required|date_format:Y-m-d|after_or_equal:check_in',
                'rooms' => 'required|integer|between:1,10000',
                'sale_price' => 'required|numeric|between:0,9999999999.99',
                'cost_price' => 'required|numeric|between:0,9999999999.99',
                'currency' => 'required|in:USD,IQD',
                'payment_status' => 'required|in:paid,partial,unpaid',
                'supplier_id' => 'nullable|integer|exists:suppliers,id',
                'notes' => 'nullable|string|max:5000',
            ],
            'transfer' => [
                'transfer_id' => 'required|string|max:100',
                'transfer_date' => 'required|date_format:Y-m-d',
                'transfer_time' => 'nullable|date_format:H:i,H:i:s',
                'customer_name' => 'required|string|max:255',
                'supplier_name' => 'required|string|max:255',
                'transfer_type' => 'required|string|max:100',
                'airport_name' => 'required|string|max:255',
                'hotel_name' => 'required|string|max:255',
                'country' => 'required|string|max:100',
                'city' => 'required|string|max:100',
                'currency' => 'nullable|in:USD,IQD',
                'notes' => 'nullable|string|max:5000',
                'sale_price' => 'nullable|numeric|between:0,9999999999.99',
                'cost_price' => 'nullable|numeric|between:0,9999999999.99',
            ],
            'travel-group' => [
                'group_name' => 'required|string|max:255',
                'issue_date' => 'required|date_format:Y-m-d',
                'customer_name' => 'required|string|max:255',
                'supplier_name' => 'required|string|max:255',
                'country' => 'required|string|max:100',
                'city' => 'required|string|max:100',
                'sale_price' => 'nullable|numeric|between:0,9999999999.99',
                'cost_price' => 'nullable|numeric|between:0,9999999999.99',
            ],
            'visa' => [
                'customer_id' => 'nullable|integer|exists:customers,id',
                'customer_role' => 'nullable|in:customer,agent',
                'applicant_name' => 'required|string|max:255',
                'phone' => 'nullable|string|max:50',
                'visa_type' => 'nullable|string|max:100',
                'country' => 'nullable|string|max:100',
                'reference_number' => 'nullable|string|max:50',
                'visa_date' => 'nullable|date_format:Y-m-d',
                'processed_by' => 'nullable|in:in_house,supplier',
                'supplier_id' => 'nullable|integer|exists:suppliers,id',
                'currency' => 'nullable|in:USD,IQD',
                'amount_received' => 'nullable|numeric|between:0,9999999999.99',
                'payment_status' => 'nullable|in:paid,partial,unpaid',
                'application_status' => 'nullable|in:pending,processing,approved,rejected',
                'notes' => 'nullable|string|max:5000',
                'sale_price' => 'nullable|numeric|between:0,9999999999.99',
                'cost_price' => 'nullable|numeric|between:0,9999999999.99',
            ],
            'visa-application' => [
                'customer_name' => 'required|string|max:255',
                'phone_number' => 'nullable|string|max:50',
                'passport_number' => 'nullable|string|max:100',
                'destination_country' => 'required|string|max:100',
                'travel_date' => 'required|date_format:Y-m-d',
                'applying_date' => 'required|date_format:Y-m-d',
                'supplier_id' => 'nullable|integer|exists:suppliers,id',
                'notes' => 'nullable|string|max:5000',
                'translation_pieces' => 'nullable|integer|min:1',
                'services' => 'required|array|min:1|max:100',
                'service_price' => 'nullable|array|max:100',
                'services.*' => 'required|string|max:100',
                'service_price.*' => 'nullable|numeric|between:0,9999999999.99',
            ],
            'customer' => [
                'name' => 'required|string|max:255',
                'role' => 'nullable|in:customer,agent',
                'phone' => 'nullable|string|max:50',
                'email' => 'nullable|email|max:255',
                'address' => 'nullable|string|max:5000',
                'notes' => 'nullable|string|max:5000',
            ],
            'supplier' => [
                'company_name' => 'required|string|max:255',
                'type' => 'required|in:airline,visa_agency,hotel,other',
                'contact_person' => 'nullable|string|max:255',
                'phone' => 'nullable|string|max:50',
                'email' => 'nullable|email|max:255',
                'address' => 'nullable|string|max:5000',
                'notes' => 'nullable|string|max:5000',
            ],
            'currency' => [
                'usd_to_iqd' => 'required|numeric|gt:0',
            ],
            'whatsapp' => [
                'phone' => 'required|string|max:50',
                'message' => 'required|string|max:5000',
                'customer_id' => 'nullable|integer|exists:customers,id',
            ],
            'visa-tools' => [
                'action' => 'required|in:load_sample,export',
            ],
            'catalogue' => [
                'country_name' => 'required|string|max:150',
                'visa_type' => 'required|string|max:150',
                'flag' => 'nullable|string|max:100',
                'accent_color' => 'nullable|hex_color',
                'pill_bg' => 'nullable|hex_color',
                'pill_color' => 'nullable|hex_color',
                'customer_price' => 'required|string|max:200',
                'company_price' => 'nullable|string|max:200',
                'processing_time' => 'required|string|max:200',
                'validity' => 'required|string|max:200',
                'stay' => 'required|string|max:200',
                'note' => 'nullable|string|max:5000',
                'alert_note' => 'nullable|string|max:5000',
                'documents' => 'nullable|string|max:15000',
                'multi_option' => 'nullable|in:yes,no',
                'option_labels' => 'nullable|string|max:5000',
                'option_prices' => 'nullable|string|max:5000',
                'option_coprices' => 'nullable|string|max:5000',
            ],
            'visa-service' => [
                'service_key' => 'nullable|string|max:100',
                'country' => 'nullable|string|max:150',
                'visa_type' => 'nullable|string|max:150',
                'flag_emoji' => 'nullable|string|max:50',
                'price' => 'nullable|string|max:200',
                'processing_time' => 'nullable|string|max:200',
                'validity' => 'nullable|string|max:200',
                'max_stay' => 'nullable|string|max:200',
                'note' => 'nullable|string|max:5000',
                'alert_note' => 'nullable|string|max:5000',
                'category' => 'nullable|string|max:100',
                'is_active' => 'nullable|string|max:10',
                'save_visa' => 'nullable|string|max:10',
                'delete_visa' => 'nullable|string|max:10',
                'documents' => 'nullable|array|max:100',
                'documents.*' => 'nullable|string|max:255',
            ],
            'investment' => [
                'investment_date' => 'required|date_format:Y-m-d',
                'description' => 'required|string|max:255',
                'amount_usd' => 'required|decimal:0,2|min:0|max:9999999999.99',
                'amount_iqd' => 'required|decimal:0,2|min:0|max:9999999999999.99',
                'source' => 'nullable|string|max:100',
                'notes' => 'nullable|string|max:5000',
            ],
            'receivable' => [
                'customer_id' => 'nullable|integer|exists:customers,id',
                'amount' => 'nullable|decimal:0,2|gt:0|max:9999999999.99',
                'currency' => 'nullable|in:USD,IQD',
                'due_date' => 'nullable|date_format:Y-m-d',
                'notes' => 'nullable|string|max:5000',
                'receivable_id' => 'nullable|integer|exists:receivables,id',
            ],
        };

        if ($form === 'catalogue' && str_ends_with($this->path(), '_add.php')) {
            $rules['category'] = 'required|string|max:100';
        }

        if ($form === 'visa-service' && $this->has('save_visa')) {
            $rules['country'] = 'required|string|max:150';
            $rules['visa_type'] = 'required|string|max:150';
        }

        if ($form === 'receivable') {
            foreach (['customer_id', 'amount', 'currency', 'due_date'] as $field) {
                $rules[$field] = [Rule::requiredIf($this->has('add')), ...explode('|', $rules[$field])];
            }
            $rules['receivable_id'] = [Rule::requiredIf($this->has('mark_received')), ...explode('|', $rules['receivable_id'])];
        }

        return $rules;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->route('form') === 'visa-service' && ($this->has('save_visa') || $this->has('delete_visa'))
                    && time() - (int) $this->session()->get('visa_password_confirmed_at', 0) >= 600) {
                    $validator->errors()->add('password', 'Confirm your administrator password before changing visa services.');
                }

                if ($this->route('form') === 'investment' && $validator->errors()->isEmpty()
                    && (float) $this->input('amount_usd') === 0.0 && (float) $this->input('amount_iqd') === 0.0) {
                    $validator->errors()->add('amount_usd', 'Enter an investment amount in at least one currency.');
                }
            },
        ];
    }
}
