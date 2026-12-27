<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MigrationTest extends TestCase
{
    public function test_public_pages_and_login_are_inertia_pages(): void
    {
        foreach (['/' => 'Public/Home', '/about' => 'Public/About', '/services.php' => 'Public/Services', '/admin/login.php' => 'Auth/Login'] as $url => $component) {
            $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component));
        }
    }

    public function test_admin_requires_login_and_setup_scripts_are_not_exposed(): void
    {
        $this->get('/admin/customers/list.php')->assertRedirect('/admin/login.php');
        foreach (['/check_database.php', '/tools/reset_admin_password.php', '/config/database.php', '/database/setup_final.php', '/admin/visas/test_password.php'] as $url)
            $this->get($url)->assertNotFound();
    }

    private function createUser(): User
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('username'); $table->string('password');
            $table->string('full_name'); $table->string('email')->nullable(); $table->string('role');
        });
        return User::create(['username' => 'test-admin', 'password' => Hash::make('migration-test-password'), 'full_name' => 'Test Admin', 'role' => 'admin']);
    }

    public function test_native_login_uses_existing_username_and_bridges_the_session(): void
    {
        $user = $this->createUser();
        $this->post('/admin/login.php', ['username' => 'test-admin', 'password' => 'wrong'])->assertSessionHasErrors('username');
        $this->post('/admin/login.php', ['username' => 'test-admin', 'password' => 'migration-test-password'])
            ->assertRedirect('/admin/dashboard.php')->assertSessionHas('user_id', $user->id)->assertSessionHas('role', 'admin');
        $this->assertAuthenticatedAs($user);
        $this->post('/admin/logout.php')->assertRedirect('/admin/login.php');
        $this->assertGuest();
    }

    public function test_admin_setup_creates_a_working_login(): void
    {
        $this->createUser();
        $this->assertSame(0, Artisan::call('app:create-admin', ['username' => 'new-admin', '--generate-password' => true]));
        preg_match('/Generated password: (\S+)/', Artisan::output(), $matches);
        $this->post('/admin/login.php', ['username' => 'new-admin', 'password' => $matches[1]])
            ->assertRedirect('/admin/dashboard.php');
        $this->assertAuthenticatedAs(User::where('username', 'new-admin')->first());
    }

    public function test_admin_setup_preserves_existing_accounts(): void
    {
        $user = $this->createUser();
        $originalHash = $user->password;
        $this->assertSame(1, Artisan::call('app:create-admin', ['username' => 'test-admin', '--generate-password' => true]));
        $this->assertSame($originalHash, $user->fresh()->password);
        $this->assertSame(1, User::count());
    }

    public function test_legacy_customer_form_saves_using_laravel_database_and_redirects(): void
    {
        $user = $this->createUser();
        Schema::create('customers', function (Blueprint $table) {
            $table->id(); foreach (['name','role','phone','email','address','notes'] as $field) $table->string($field)->nullable();
        });
        $this->actingAs($user)->withSession(['user_id' => $user->id, 'role' => 'admin'])
            ->get('/admin/customers/create.php')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Legacy/Page')->where('document', fn ($html) => str_contains($html, 'New Customer')));
        $this->post('/admin/customers/create.php', ['name'=>'Migration Customer','role'=>'customer','phone'=>'123','email'=>'test@example.com','address'=>'Erbil','notes'=>'Test'])
            ->assertRedirect('/admin/customers/list.php')->assertSessionHas('flash.message', 'Customer created successfully');
        $this->assertDatabaseHas('customers', ['name'=>'Migration Customer']);
    }

    public function test_currency_api_keeps_its_json_response(): void
    {
        Schema::create('currency_rates', function (Blueprint $table) { $table->id(); $table->decimal('usd_to_iqd', 12, 2); });
        DB::table('currency_rates')->insert(['usd_to_iqd'=>1460]);
        $this->get('/api/currency.php?amount=2&from=USD')->assertOk()->assertJsonPath('data.converted', 2920);
    }
}
