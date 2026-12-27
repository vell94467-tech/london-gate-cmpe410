<?php

namespace App\Http\Controllers;

use App\Accounting\Access;
use App\Http\Requests\SaveBannerRequest;
use App\Models\HomepageBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class HomepageBannerController extends Controller
{
    public function home()
    {
        return Inertia::render('Public/Home', ['bannerSlides' => HomepageBanner::publicSlides()]);
    }

    public function index(Request $request)
    {
        Access::check($request->user(), 'settings');

        return Inertia::render('Admin/Books/Banners', [
            'banners' => HomepageBanner::orderBy('sort_order')->orderBy('id')->get()->map(fn ($banner) => [
                ...$banner->slide(), 'is_active' => $banner->is_active,
            ]),
        ]);
    }

    public function store(SaveBannerRequest $request)
    {
        $data = $request->validated();
        $path = $request->file('image')->store('homepage-banners', 'local');
        abort_unless($path, 500, 'The banner photo could not be stored.');

        try {
            HomepageBanner::create([
                'name' => $data['name'], 'alt_text' => $data['alt_text'], 'is_active' => $data['is_active'],
                'image_path' => $path, 'sort_order' => (HomepageBanner::max('sort_order') ?? -1) + 1,
            ]);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('success', 'Banner photo added.');
    }

    public function update(SaveBannerRequest $request, HomepageBanner $banner)
    {
        $data = $request->validated();
        unset($data['image']);
        $oldPath = $banner->image_path;
        $newPath = null;
        if ($request->hasFile('image')) {
            $newPath = $request->file('image')->store('homepage-banners', 'local');
            abort_unless($newPath, 500, 'The banner photo could not be stored.');
            $data['image_path'] = $newPath;
            $data['asset_path'] = null;
        }

        try {
            $banner->update($data);
        } catch (\Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }
            throw $exception;
        }
        if ($newPath && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', 'Banner photo updated.');
    }

    public function move(Request $request, HomepageBanner $banner)
    {
        Access::check($request->user(), 'settings');
        $direction = $request->validate(['direction' => 'required|in:up,down'])['direction'];
        DB::transaction(function () use ($banner, $direction) {
            $ids = HomepageBanner::orderBy('sort_order')->orderBy('id')->lockForUpdate()->pluck('id')->all();
            $from = array_search($banner->id, $ids, true);
            abort_if($from === false, 404);
            $to = $from + ($direction === 'up' ? -1 : 1);
            if ($to < 0 || $to >= count($ids)) {
                return;
            }
            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];
            foreach ($ids as $order => $id) {
                HomepageBanner::whereKey($id)->update(['sort_order' => $order]);
            }
        });

        return back()->with('success', 'Banner order updated.');
    }

    public function destroy(Request $request, HomepageBanner $banner)
    {
        Access::check($request->user(), 'settings');
        $path = $banner->image_path;
        $banner->delete();
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return back()->with('success', 'Banner photo removed.');
    }

    public function image(Request $request, HomepageBanner $banner)
    {
        if (! $banner->is_active) {
            abort_unless(in_array('settings', Access::permissions($request->user()), true), 404);
        }
        abort_unless($banner->image_path && Storage::disk('local')->exists($banner->image_path), 404);

        $response = response()->file(Storage::disk('local')->path($banner->image_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $banner->is_active ? 'public, max-age=3600' : 'private, no-store',
        ]);
        if (! $banner->is_active) {
            $response->setPrivate();
        }

        return $response;
    }
}
