<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VisaApplicationListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            foreach (['username', 'password', 'full_name', 'role'] as $field) {
                $table->string($field);
            }
        });
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
        });
        Schema::create('visa_applications', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('phone_number')->nullable();
            $table->string('destination_country');
            $table->date('travel_date')->nullable();
            $table->date('applying_date')->nullable();
            $table->unsignedInteger('supplier_id')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('total_price', 12, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('visa_application_services', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('application_id');
            $table->string('service_name');
            $table->decimal('price', 12, 2)->default(0);
        });
        $user = User::create(['username' => 'visa-admin', 'password' => 'unused', 'full_name' => 'Visa Admin', 'role' => 'admin']);
        $this->actingAs($user)->withSession(['user_id' => $user->id, 'role' => 'admin']);
    }

    private function listPage(): string
    {
        return $this->get('/admin/visa_applications/list.php')->assertOk()->viewData('page')['props']['document'];
    }

    public function test_list_shows_each_application_with_its_own_services_in_order(): void
    {
        DB::table('suppliers')->insert(['id' => 1, 'company_name' => 'Demo Supplier']);
        DB::table('visa_applications')->insert([
            ['id' => 1, 'customer_name' => 'First Traveler', 'destination_country' => 'Turkey', 'supplier_id' => 1, 'total_price' => 1350.5],
            ['id' => 2, 'customer_name' => 'Second Traveler', 'destination_country' => 'Georgia', 'supplier_id' => null, 'total_price' => 40],
        ]);
        DB::table('visa_application_services')->insert([
            ['application_id' => 1, 'service_name' => 'Embassy fee', 'price' => 100],
            ['application_id' => 2, 'service_name' => 'Photo', 'price' => 40],
            ['application_id' => 1, 'service_name' => 'Translation', 'price' => 1250.5],
        ]);

        $page = $this->listPage();

        $this->assertStringContainsString('<td>Embassy fee ($100.00), Translation ($1,250.50)</td>', $page);
        $this->assertStringContainsString('<td>Photo ($40.00)</td>', $page);
        $this->assertStringContainsString('<td>Demo Supplier</td>', $page);
        $this->assertLessThan(strpos($page, 'First Traveler'), strpos($page, 'Second Traveler'));
    }

    public function test_list_opens_when_an_application_has_no_services(): void
    {
        DB::table('visa_applications')->insert(['customer_name' => 'Solo Traveler', 'destination_country' => 'Turkey']);

        $this->assertStringContainsString('Solo Traveler', $this->listPage());
    }

    public function test_list_opens_when_there_are_no_applications(): void
    {
        $this->assertStringContainsString('No applications yet', $this->listPage());
    }
}
