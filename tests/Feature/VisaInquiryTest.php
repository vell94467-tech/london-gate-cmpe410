<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class VisaInquiryTest extends TestCase
{
    private User $admin;
    private array $visa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['visas.catalogue_path' => Storage::disk('local')->path('visas.json'), 'visas.backup_path' => Storage::disk('local')->path('visas-backup.json')]);
        $this->visa = ['id' => 'ae-extension', 'flag' => 'AE', 'name' => 'UAE — Visa Extension', 'g' => 'gulf', 'type' => 'Visa Extension', 'price' => '$265', 'coPrice' => '$200', 'proc' => '1 working day', 'val' => 'Extension of current visa', 'stay' => 'Per extension terms', 'docs' => ['Passport copy'], 'note' => 'Original note', 'opts' => [['coPrice' => '$190', 'name' => 'Existing option']], 'activeOpt' => 0];
        file_put_contents(config('visas.catalogue_path'), json_encode(['visas' => [$this->visa], 'version' => 'preserve-this']));
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            foreach (['username', 'password', 'full_name', 'role', 'accounting_role'] as $field) {
                $table->string($field);
            }
        });
        Schema::create('acct_audit', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('entity_id');
            foreach (['action', 'entity_type', 'reason', 'details'] as $field) {
                $table->text($field);
            }
        });
        Schema::create('visa_requests', function (Blueprint $table) {
            $table->increments('id');
            $table->string('applicant_name', 100);
            $table->string('phone', 30)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('visa_type', 100)->nullable();
            $table->string('reference_number', 50)->nullable();
            $table->string('status')->default('new');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
        // An inquiry received before this feature must remain visible and unchanged.
        DB::table('visa_requests')->insert(['applicant_name' => 'Existing Customer', 'phone' => '0750 111 2233', 'country' => 'Jordan', 'visa_type' => 'Tourist', 'reference_number' => 'REF-OLD', 'status' => 'processing', 'notes' => 'Existing customer message']);
        (require database_path('migrations/2026_11_06_000000_add_visa_inquiry_follow_up_fields.php'))->up();
        $this->admin = User::create(['username' => 'visa-admin', 'password' => 'unused', 'full_name' => 'Administrator', 'role' => 'admin', 'accounting_role' => 'super_admin']);
    }

    private function requestData(array $overrides = []): array
    {
        return array_replace(['applicant_name' => 'New Customer', 'phone' => '+964 (750) 123-4567', 'country' => 'Forged destination', 'visa_type' => 'Tourist', 'visa_id' => 'ae-extension', 'notes' => 'Please call in the afternoon.'], $overrides);
    }

    public function test_selected_visa_is_prefilled_without_company_costs_and_saved_with_callback_details(): void
    {
        $this->get('/customer/visa_services.php?visa=ae-extension')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Request')
            ->where('selectedVisa', ['id' => 'ae-extension', 'name' => $this->visa['name'], 'type' => 'Visa Extension']));
        $this->post('/customer/visa_services.php', $this->requestData(['follow_up_status' => 'closed', 'status' => 'approved']))->assertSessionHasNoErrors()->assertSessionHas('success', fn ($message) => str_contains($message, 'We will call you') && preg_match('/REF-[A-Z0-9]{12}/', $message));
        $this->assertDatabaseHas('visa_requests', ['applicant_name' => 'New Customer', 'phone' => '+9647501234567', 'country' => $this->visa['name'], 'visa_type' => 'Visa Extension', 'catalogue_id' => 'ae-extension', 'catalogue_name' => $this->visa['name'], 'catalogue_type' => 'Visa Extension', 'follow_up_status' => 'new', 'status' => 'new']);
        $this->assertDatabaseCount('visa_requests', 2);
    }

    public function test_a_callback_number_is_required_and_arabic_digits_are_supported(): void
    {
        foreach (['', 'abc1234567', '12345', '+1234567890123456', 'javascript:1234567'] as $phone) {
            $this->post('/customer/visa_services.php', $this->requestData(['phone' => $phone]))->assertSessionHasErrors('phone');
        }
        $this->assertDatabaseCount('visa_requests', 1);
        $this->post('/customer/visa_services.php', $this->requestData(['phone' => '٠٧٥٠ ١٢٣ ٤٥٦٧']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('visa_requests', ['applicant_name' => 'New Customer', 'phone' => '07501234567']);
    }

    public function test_general_visa_requests_still_work_and_stale_catalogue_ids_are_rejected(): void
    {
        $this->get('/customer/visa_services.php?destination=Jordan')->assertOk()->assertInertia(fn (Assert $page) => $page->where('destination', 'Jordan')->where('selectedVisa', null));
        $this->post('/customer/visa_services.php', $this->requestData(['visa_id' => 'removed-entry']))->assertSessionHasErrors('visa_id');
        $this->assertDatabaseCount('visa_requests', 1);
        $this->post('/customer/visa_services.php', $this->requestData(['visa_id' => '', 'country' => 'Jordan']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('visa_requests', ['applicant_name' => 'New Customer', 'country' => 'Jordan', 'catalogue_id' => null]);
    }

    public function test_inbox_requires_staff_access_and_existing_requests_are_preserved(): void
    {
        $this->get('/admin/books/visa-inquiries')->assertRedirect('/admin/login.php');
        $this->post('/admin/books/visa-inquiries/1', ['follow_up_status' => 'closed'])->assertRedirect('/admin/login.php');
        $viewer = User::create(['username' => 'viewer', 'password' => 'unused', 'full_name' => 'Viewer', 'role' => 'staff', 'accounting_role' => 'viewer']);
        $this->actingAs($viewer)->get('/admin/books/visa-inquiries')->assertForbidden();
        $this->post('/admin/books/visa-inquiries/1', ['follow_up_status' => 'closed'])->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/books/visa-inquiries')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/Books/VisaInquiries')
            ->where('inquiries.data.0.reference_number', 'REF-OLD')->where('inquiries.data.0.follow_up_status', 'new')->where('inquiries.data.0.call_url', 'tel:07501112233')->where('visaInquiryCount', 1));
        $this->assertDatabaseHas('visa_requests', ['id' => 1, 'status' => 'processing', 'notes' => 'Existing customer message']);
    }

    public function test_staff_can_record_follow_up_without_changing_customer_message_or_application_status(): void
    {
        $staff = User::create(['username' => 'staff', 'password' => 'unused', 'full_name' => 'Staff', 'role' => 'staff', 'accounting_role' => 'employee']);
        $this->actingAs($staff)->from('/admin/books/visa-inquiries')->post('/admin/books/visa-inquiries/1', ['follow_up_status' => 'contacted', 'follow_up_notes' => 'Called; waiting for passport.'])->assertRedirect('/admin/books/visa-inquiries')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('visa_requests', ['id' => 1, 'follow_up_status' => 'contacted', 'follow_up_notes' => 'Called; waiting for passport.', 'followed_up_by' => $staff->id, 'status' => 'processing', 'notes' => 'Existing customer message']);
        $this->assertDatabaseHas('acct_audit', ['user_id' => $staff->id, 'entity_type' => 'visa_inquiry', 'entity_id' => 1]);
        $this->get('/admin/books/visa-inquiries')->assertInertia(fn (Assert $page) => $page->where('visaInquiryCount', 0));
        $this->post('/admin/books/visa-inquiries/1', ['follow_up_status' => 'approved'])->assertSessionHasErrors('follow_up_status');
        $this->post('/admin/books/visa-inquiries/999', ['follow_up_status' => 'closed'])->assertNotFound();
    }

    public function test_inbox_search_status_filter_and_pagination_keep_all_requests_accessible(): void
    {
        for ($i = 0; $i < 22; $i++) {
            DB::table('visa_requests')->insert(['applicant_name' => 'Customer '.$i, 'phone' => '+9647501234567', 'country' => 'UAE', 'follow_up_status' => $i === 0 ? 'closed' : 'new']);
        }
        $this->actingAs($this->admin)->get('/admin/books/visa-inquiries')->assertInertia(fn (Assert $page) => $page->has('inquiries.data', 20)->where('inquiries.total', 23)->where('inquiries.last_page', 2));
        $this->get('/admin/books/visa-inquiries?page=2')->assertInertia(fn (Assert $page) => $page->has('inquiries.data', 3));
        $this->get('/admin/books/visa-inquiries?status=closed&search=Customer')->assertInertia(fn (Assert $page) => $page->has('inquiries.data', 1)->where('inquiries.data.0.applicant_name', 'Customer 0'));
        $this->get('/admin/books/visa-inquiries?search=REF-OLD')->assertInertia(fn (Assert $page) => $page->has('inquiries.data', 1));
    }

    public function test_every_public_card_field_is_editable_and_company_costs_stay_private(): void
    {
        $changes = array_replace($this->visa, ['original_id' => $this->visa['id'], 'flag' => '🇯🇴', 'name' => 'Jordan express', 'g' => 'asia', 'type' => 'Express visa', 'price' => '$140', 'coPrice' => '$100', 'proc' => '2 days', 'val' => '60 days', 'stay' => '30 days', 'note' => 'Bring your original passport.', 'docs' => ['Passport', 'Photo']]);
        $this->actingAs($this->admin)->post('/admin/visa_admin.php', $changes)->assertSessionHasNoErrors();
        $saved = json_decode(file_get_contents(config('visas.catalogue_path')), true);
        foreach (['flag', 'name', 'g', 'type', 'price', 'coPrice', 'proc', 'val', 'stay', 'note', 'docs'] as $field) {
            $this->assertSame($changes[$field], $saved['visas'][0][$field]);
        }
        $this->assertSame('preserve-this', $saved['version']);
        $this->assertSame($this->visa['opts'], $saved['visas'][0]['opts']);
        $this->assertFileExists(config('visas.backup_path'));
        $this->app['auth']->forgetGuards();
        $this->get('/visas')->assertOk()->assertInertia(fn (Assert $page) => $page->where('visas.0.flag', '🇯🇴')->where('visas.0.price', '$140')->where('visas.0.docs', ['Passport', 'Photo'])->missing('visas.0.coPrice')->missing('visas.0.opts'));
        $json = $this->get('/customer/visas_data.json')->assertOk()->assertJsonPath('visas.0.name', 'Jordan express')->json();
        $this->assertArrayNotHasKey('coPrice', $json['visas'][0]);
        $this->assertArrayNotHasKey('coPrice', $json['visas'][0]['opts'][0]);
        $this->get('/customer/visa_services.php?visa=ae-extension')->assertInertia(fn (Assert $page) => $page->where('selectedVisa.type', 'Express visa'));
    }
}
