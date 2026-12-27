<?php

namespace Database\Factories;

use App\Models\VisaInquiry;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<VisaInquiry> */
class VisaInquiryFactory extends Factory
{
    protected $model = VisaInquiry::class;

    public function definition(): array
    {
        return [
            'applicant_name' => fake()->name(),
            'phone' => '+12025550123',
            'country' => 'United Kingdom',
            'visa_type' => 'Tourism',
            'reference_number' => 'REF-'.strtoupper(Str::random(12)),
            'follow_up_status' => 'new',
        ];
    }
}
