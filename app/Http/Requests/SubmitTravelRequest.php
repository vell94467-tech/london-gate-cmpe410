<?php

namespace App\Http\Requests;

use App\Support\CallbackPhone;
use Illuminate\Foundation\Http\FormRequest;

class SubmitTravelRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->route('kind') === 'visa' && is_string($this->input('phone'))) {
            $this->merge(['phone' => CallbackPhone::normalize($this->input('phone'))]);
        }
    }

    public function rules(): array
    {
        $kind = $this->route('kind') ?? 'contact';
        return match($kind) {
            'flight'=>['name'=>'required|string|max:100','phone'=>'required|string|max:30','route'=>'required|string|max:200','travel_date'=>'required|date_format:Y-m-d|after_or_equal:today','passengers'=>'required|integer|min:1|max:100','notes'=>'nullable|string|max:5000'],
            'hotel'=>['name'=>'required|string|max:100','phone'=>'required|string|max:30','city'=>'required|string|max:100','country'=>'required|string|max:100','check_in'=>'required|date_format:Y-m-d|after_or_equal:today','check_out'=>'required|date_format:Y-m-d|after:check_in','rooms'=>'required|integer|min:1|max:100','guests'=>'required|integer|min:1|max:200','notes'=>'nullable|string|max:5000'],
            'visa'=>['applicant_name'=>'required|string|max:100','phone'=>['required','string','regex:/^\+?[0-9]{7,15}$/D'],'country'=>'required|string|max:150','visa_type'=>'required|string|max:150','visa_id'=>'nullable|string|max:80|regex:/^[a-zA-Z0-9_-]+$/','notes'=>'nullable|string|max:5000'],
            default=>['name'=>'required|string|max:100','phone'=>'nullable|string|max:30','email'=>'nullable|email|max:100','subject'=>'nullable|string|max:200','message'=>'required|string|max:5000'],
        };
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Enter a phone number with 7 to 15 digits, including the country code if needed.'];
    }
}
