<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApplicationTrackingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['visa_requests', 'visas'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->string('applicant_name');
                $table->string('reference_number');
                $table->string('country')->nullable();
                $table->string('visa_type')->nullable();
                $table->string($name === 'visas' ? 'application_status' : 'status')->default($name === 'visas' ? 'pending' : 'new');
                $table->timestamp('created_at')->useCurrent();
                foreach (['phone', 'notes', 'passport_file'] as $field) {
                    $table->text($field)->nullable();
                }
                if ($name === 'visa_requests') {
                    $table->text('follow_up_notes')->nullable();
                } else {
                    $table->unsignedInteger('customer_id')->nullable();
                    $table->decimal('cost_price', 12, 2)->default(0);
                }
            });
        }
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
    }

    private function checkDocument(string $query, callable $check): void
    {
        $this->get('/customer/track_application.php'.$query)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Legacy/Page')->where('document', $check));
    }

    public function test_empty_unknown_and_malformed_references_are_handled_without_server_errors(): void
    {
        foreach (['', '?ref=', '?ref=%20%20%20'] as $query) {
            $this->checkDocument($query, fn ($html) => str_contains($html, 'Track Your Application') && ! str_contains($html, 'Application Details'));
        }
        $this->checkDocument('?ref=REF-MISSING', fn ($html) => str_contains($html, 'Not Found!') && ! str_contains($html, 'Application Details'));
        $this->checkDocument('?ref=0', fn ($html) => str_contains($html, 'Not Found!') && ! str_contains($html, 'Application Details'));
        foreach (['?ref[]=invalid', '?ref='.str_repeat('A', 51)] as $query) {
            $this->checkDocument($query, fn ($html) => str_contains($html, 'Enter a reference number of up to 50 characters.') && ! str_contains($html, 'Application Details'));
        }
    }

    public function test_customer_request_reference_shows_status_and_excludes_private_information(): void
    {
        DB::table('visa_requests')->insert(['applicant_name' => 'QA Traveller', 'reference_number' => 'REF-REQUEST', 'country' => 'Jordan', 'visa_type' => 'Tourist', 'status' => 'new', 'phone' => 'PRIVATE-PHONE', 'notes' => 'PRIVATE-MESSAGE', 'follow_up_notes' => 'PRIVATE-STAFF-NOTES', 'passport_file' => 'PRIVATE-PASSPORT.pdf']);
        $this->checkDocument('?ref=%20REF-REQUEST%20', fn ($html) => str_contains($html, 'QA Traveller') && str_contains($html, 'Jordan') && str_contains($html, 'status-new') && ! str_contains($html, 'PRIVATE-'));
        DB::table('visa_requests')->where('reference_number', 'REF-REQUEST')->update(['status' => 'processing']);
        $this->checkDocument('?ref=REF-REQUEST', fn ($html) => str_contains($html, 'currently being processed'));
    }

    public function test_the_reference_given_after_a_visa_inquiry_can_be_tracked(): void
    {
        $this->post('/customer/visa_services.php', ['applicant_name' => 'Round Trip Traveller', 'phone' => '07501234567', 'country' => 'Jordan', 'visa_type' => 'Tourist', 'notes' => 'PRIVATE-CALLBACK-DETAILS'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        preg_match('/REF-[A-Z0-9]{12}/', $this->app['session']->get('success'), $matches);
        $this->assertNotEmpty($matches);
        $this->assertDatabaseHas('visa_requests', ['reference_number' => $matches[0], 'applicant_name' => 'Round Trip Traveller']);
        $this->checkDocument('?ref='.$matches[0], fn ($html) => str_contains($html, 'Round Trip Traveller') && str_contains($html, 'status-new') && ! str_contains($html, 'PRIVATE-CALLBACK-DETAILS'));
    }

    public function test_processed_visa_references_show_each_application_status(): void
    {
        $messages = ['pending' => 'being reviewed', 'processing' => 'currently being processed', 'approved' => 'has been approved', 'rejected' => 'application was rejected'];
        foreach ($messages as $status => $message) {
            DB::table('visas')->insert(['applicant_name' => 'Processed Traveller', 'reference_number' => 'REF-'.$status, 'country' => 'UAE', 'visa_type' => 'Visit', 'application_status' => $status, 'cost_price' => '987654.32', 'notes' => 'PRIVATE-SUPPLIER-NOTES']);
            $this->checkDocument('?ref=REF-'.$status, fn ($html) => str_contains($html, 'status-'.$status) && str_contains($html, $message) && ! str_contains($html, '987654.32') && ! str_contains($html, 'PRIVATE-SUPPLIER-NOTES'));
        }
    }

    public function test_a_processed_visa_takes_precedence_over_its_original_request(): void
    {
        DB::table('visa_requests')->insert(['applicant_name' => 'QA Traveller', 'reference_number' => 'REF-SHARED', 'status' => 'new']);
        DB::table('visas')->insert(['applicant_name' => 'QA Traveller', 'reference_number' => 'REF-SHARED', 'application_status' => 'approved']);
        $this->checkDocument('?ref=REF-SHARED', fn ($html) => str_contains($html, 'status-approved') && str_contains($html, 'has been approved') && ! str_contains($html, 'status-new'));
        $this->assertDatabaseHas('visa_requests', ['reference_number' => 'REF-SHARED', 'status' => 'new']);
    }

    public function test_reference_and_applicant_text_is_escaped(): void
    {
        DB::table('visa_requests')->insert(['applicant_name' => '<script>alert(1)</script>', 'reference_number' => 'REF-SAFE', 'status' => 'new']);
        $this->checkDocument('?ref=REF-SAFE', fn ($html) => str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;') && ! str_contains($html, '<script>alert(1)</script>'));
        $this->checkDocument('?ref='.urlencode('"><img src=x onerror=alert(1)>'), fn ($html) => str_contains($html, '&lt;img') && ! str_contains($html, '<img src=x onerror=alert(1)>'));
    }
}
