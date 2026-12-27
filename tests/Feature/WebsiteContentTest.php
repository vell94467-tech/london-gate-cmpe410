<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebsiteAsset;
use App\Models\WebsiteContent;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WebsiteContentTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            foreach (['username', 'password', 'full_name', 'role', 'accounting_role'] as $field) {
                $table->string($field);
            }
        });
        (require database_path('migrations/2026_11_05_000001_create_website_content_tables.php'))->up();
        $this->admin = User::create(['username' => 'website-admin', 'password' => 'unused', 'full_name' => 'Website Admin', 'role' => 'admin', 'accounting_role' => 'super_admin']);
    }

    public function test_existing_public_content_is_preserved_and_shared_across_pages(): void
    {
        foreach (['/' => 'Public/Home', '/about' => 'Public/About', '/services' => 'Public/Services', '/contact' => 'Public/Request'] as $path => $component) {
            $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->component($component)
                ->where('website.hero.line1', 'Go somewhere')->where('website.brand.name', 'LONDON GATE')->has('website.services.cards', 6));
        }
    }

    public function test_only_super_admins_can_view_or_save_the_website_editor(): void
    {
        $this->get('/admin/books/website')->assertRedirect('/admin/login.php');
        $this->post('/admin/books/website', ['content' => config('website')])->assertRedirect('/admin/login.php');
        foreach (['accountant', 'employee', 'viewer'] as $role) {
            $user = User::create(['username' => $role, 'password' => 'unused', 'full_name' => $role, 'role' => 'staff', 'accounting_role' => $role]);
            $this->actingAs($user)->get('/admin/books/website')->assertForbidden();
            $this->post('/admin/books/website', ['content' => config('website')])->assertForbidden();
        }
        $this->assertSame(config('website.hero.line1'), WebsiteContent::current()['hero']['line1']);
        $this->actingAs($this->admin)->get('/admin/books/website')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Admin/Books/Website')->has('content.destinations', 3));
    }

    public function test_text_contact_and_form_encoded_section_changes_reach_the_public_pages(): void
    {
        $data = config('website');
        $data['hero']['line1'] = 'Explore with us';
        $data['contact']['phone'] = '0750 123 4567';
        $data['contact']['whatsapp'] = '9647501234567';
        $data['about']['title'] = 'A personal travel team';
        $data['services']['cards'][0]['description'] = 'Personal flight planning from Erbil.';
        $data['sections']['tracking'] = '0';
        $this->actingAs($this->admin)->from('/admin/books/website')->post('/admin/books/website', ['content' => $data])->assertRedirect('/admin/books/website')->assertSessionHasNoErrors();
        $this->assertFalse(WebsiteContent::current()['sections']['tracking']);
        auth()->logout();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('website.hero.line1', 'Explore with us')->where('website.sections.tracking', false)->where('website.contact.whatsapp', '9647501234567'));
        $this->get('/about')->assertInertia(fn (Assert $page) => $page->where('website.about.title', 'A personal travel team'));
        $this->get('/services')->assertInertia(fn (Assert $page) => $page->where('website.services.cards.0.description', 'Personal flight planning from Erbil.'));
    }

    public function test_photo_uploads_are_public_and_replaced_files_are_cleaned_up(): void
    {
        $this->actingAs($this->admin)->post('/admin/books/website', ['content' => config('website'), 'uploads' => ['destination_0' => UploadedFile::fake()->image('valley.jpg', 1200, 700)]])->assertSessionHasNoErrors();
        $asset = WebsiteAsset::firstOrFail();
        $oldPath = $asset->path;
        Storage::disk('local')->assertExists($oldPath);
        $this->assertSame($asset->publicUrl(), WebsiteContent::current()['destinations'][0]['image']);
        auth()->logout();
        $this->get($asset->publicUrl())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($this->admin)->post('/admin/books/website', ['content' => WebsiteContent::current(), 'uploads' => ['destination_0' => UploadedFile::fake()->image('new-valley.jpg', 1200, 700)]])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($oldPath);
        $this->assertDatabaseMissing('website_assets', ['id' => $asset->id]);
        $this->assertSame(1, WebsiteAsset::count());
    }

    public function test_invalid_contacts_images_and_unexpected_fields_are_rejected_without_partial_saves(): void
    {
        $this->actingAs($this->admin);
        $bad = config('website');
        $bad['contact']['email'] = 'not-an-email';
        $bad['contact']['whatsapp'] = 'javascript:alert(1)';
        $bad['hero']['line1'] = str_repeat('x', 81);
        $bad['destinations'][0]['image'] = 'https://untrusted.invalid/photo.jpg';
        $bad['unexpected'] = 'value';
        $this->post('/admin/books/website', ['content' => $bad])->assertSessionHasErrors(['content', 'content.contact.email', 'content.contact.whatsapp', 'content.hero.line1', 'content.destinations.0.image']);
        $this->post('/admin/books/website', ['content' => config('website'), 'uploads' => ['home_story' => UploadedFile::fake()->create('script.php', 1, 'application/x-php')]])->assertSessionHasErrors('uploads.home_story');
        $this->assertSame(config('website'), WebsiteContent::current());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_public_pages_still_work_when_the_website_table_is_not_installed_yet(): void
    {
        Schema::drop('website_contents');
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->where('website.hero.line1', 'Go somewhere'));
    }
}
