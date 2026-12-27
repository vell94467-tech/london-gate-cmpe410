<?php

namespace Tests\Feature;

use App\Models\HomepageBanner;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomepageBannerTest extends TestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->string('password');
            $table->string('full_name');
            $table->string('role');
            $table->string('accounting_role');
        });
        (require database_path('migrations/2026_11_05_000000_create_homepage_banners_table.php'))->up();
        $this->admin = User::create(['username' => 'banner-admin', 'password' => 'unused', 'full_name' => 'Banner Admin', 'role' => 'admin', 'accounting_role' => 'super_admin']);
    }

    private function upload(): HomepageBanner
    {
        $this->actingAs($this->admin)->from('/admin/books/banners')->post('/admin/books/banners', [
            'name' => 'Coast', 'alt_text' => 'A quiet coast at sunset', 'is_active' => true,
            'image' => UploadedFile::fake()->image('coast.jpg', 1200, 600),
        ])->assertRedirect('/admin/books/banners')->assertSessionHasNoErrors();

        return HomepageBanner::latest('id')->firstOrFail();
    }

    public function test_public_homepages_receive_ordered_slides_and_original_lake_fallback(): void
    {
        foreach (['/', '/index.php'] as $path) {
            $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Home')
                ->has('bannerSlides', 4)->where('bannerSlides.0.image', '/assets/images/journey-lake.jpg'));
        }
        HomepageBanner::query()->update(['is_active' => false]);
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('bannerSlides', 1)->where('bannerSlides.0.image', '/assets/images/journey-lake.jpg'));
        HomepageBanner::query()->delete();
        $this->assertCount(1, HomepageBanner::publicSlides());
    }

    public function test_guests_and_non_admin_roles_cannot_manage_banner_photos(): void
    {
        $banner = HomepageBanner::firstOrFail();
        $this->get('/admin/books/banners')->assertRedirect('/admin/login.php');
        $this->post('/admin/books/banners')->assertRedirect('/admin/login.php');
        foreach (['accountant', 'employee', 'viewer'] as $role) {
            $user = User::create(['username' => $role, 'password' => 'unused', 'full_name' => $role, 'role' => 'staff', 'accounting_role' => $role]);
            $this->actingAs($user)->get('/admin/books/banners')->assertForbidden();
            $this->post('/admin/books/banners')->assertForbidden();
            $this->post('/admin/books/banners/'.$banner->id)->assertForbidden();
            $this->post('/admin/books/banners/'.$banner->id.'/move', ['direction' => 'down'])->assertForbidden();
            $this->delete('/admin/books/banners/'.$banner->id)->assertForbidden();
        }
        $this->assertSame(4, HomepageBanner::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_admin_can_upload_a_photo_and_visitors_can_load_it(): void
    {
        $banner = $this->upload();
        Storage::disk('local')->assertExists($banner->image_path);
        $this->get('/admin/books/banners')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Books/Banners')->has('banners', 5)->where('banners.4.name', 'Coast'));
        auth()->logout();
        $this->get($banner->slide()['image'])->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('bannerSlides.4.name', 'Coast'));
    }

    public function test_replacing_a_photo_updates_its_url_and_removes_only_the_old_upload(): void
    {
        $banner = $this->upload();
        $oldPath = $banner->image_path;
        $oldUrl = $banner->slide()['image'];
        $this->post('/admin/books/banners/'.$banner->id, [
            'name' => 'Mountains', 'alt_text' => 'A mountain valley', 'is_active' => true,
            'image' => UploadedFile::fake()->image('mountains.webp', 1600, 900),
        ])->assertSessionHasNoErrors();
        $banner->refresh();
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($banner->image_path);
        $this->assertNotSame($oldUrl, $banner->slide()['image']);
        $this->assertSame('Mountains', $banner->name);
        $this->assertFileExists(public_path('assets/images/journey-lake.jpg'));
    }

    public function test_hidden_photos_are_excluded_publicly_but_admins_can_preview_them(): void
    {
        $banner = $this->upload();
        $this->post('/admin/books/banners/'.$banner->id, [
            'name' => 'Hidden coast', 'alt_text' => $banner->alt_text, 'is_active' => false,
        ])->assertSessionHasNoErrors();
        $this->get($banner->slide()['image'])->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        auth()->logout();
        $this->get($banner->slide()['image'])->assertNotFound();
        $this->assertCount(4, HomepageBanner::publicSlides());
    }

    public function test_reordering_is_persisted_and_out_of_range_moves_are_safe(): void
    {
        $this->actingAs($this->admin);
        $last = HomepageBanner::latest('id')->firstOrFail();
        $this->post('/admin/books/banners/'.$last->id.'/move', ['direction' => 'up'])->assertSessionHasNoErrors();
        $this->assertSame(['Alpine lake', 'Istanbul', 'London', 'Dubai'], array_column(HomepageBanner::publicSlides(), 'name'));
        $first = HomepageBanner::firstOrFail();
        $this->post('/admin/books/banners/'.$first->id.'/move', ['direction' => 'up'])->assertSessionHasNoErrors();
        $this->assertSame('Alpine lake', HomepageBanner::publicSlides()[0]['name']);
        $this->post('/admin/books/banners/'.$first->id.'/move', ['direction' => 'invalid'])->assertSessionHasErrors('direction');
    }

    public function test_deleting_an_uploaded_photo_cleans_up_its_file_but_preserves_original_assets(): void
    {
        $banner = $this->upload();
        $path = $banner->image_path;
        $this->delete('/admin/books/banners/'.$banner->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('homepage_banners', ['id' => $banner->id]);
        Storage::disk('local')->assertMissing($path);
        $this->delete('/admin/books/banners/'.HomepageBanner::firstOrFail()->id)->assertSessionHasNoErrors();
        $this->assertFileExists(public_path('assets/images/journey-lake.jpg'));
    }

    public function test_invalid_images_and_missing_descriptions_do_not_create_photos(): void
    {
        $this->actingAs($this->admin);
        foreach ([
            UploadedFile::fake()->create('script.php', 1, 'application/x-php'),
            UploadedFile::fake()->image('small.jpg', 400, 200),
            UploadedFile::fake()->image('large.jpg', 1600, 900)->size(3000),
        ] as $image) {
            $this->post('/admin/books/banners', ['name' => 'Invalid', 'alt_text' => 'Scenery', 'is_active' => true, 'image' => $image])->assertSessionHasErrors('image');
        }
        $this->post('/admin/books/banners', ['name' => 'Missing description', 'is_active' => true, 'image' => UploadedFile::fake()->image('valid.jpg', 1200, 600)])->assertSessionHasErrors('alt_text');
        $this->assertSame(4, HomepageBanner::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
