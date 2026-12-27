<?php

namespace App\Http\Controllers;

use App\Accounting\Access;
use App\Http\Requests\SaveWebsiteContentRequest;
use App\Models\HomepageBanner;
use App\Models\WebsiteAsset;
use App\Models\WebsiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class WebsiteContentController extends Controller
{
    public function index(Request $request)
    {
        Access::check($request->user(), 'settings');

        return Inertia::render('Admin/Books/Website', [
            'content' => WebsiteContent::current(), 'bannerSlides' => HomepageBanner::publicSlides(),
            'images' => array_merge(collect(config('homepage.banner_defaults'))->map(fn ($slide) => ['name' => $slide['name'], 'url' => $slide['image']])->all(), WebsiteAsset::all()->map(fn ($asset) => ['name' => 'Uploaded photo #'.$asset->id, 'url' => $asset->publicUrl()])->all()),
        ]);
    }

    public function save(SaveWebsiteContentRequest $request)
    {
        $data = $request->validated('content');
        $data['brand']['logo'] ??= '';
        foreach ($data['sections'] as $key => $visible) {
            $data['sections'][$key] = (bool) $visible;
        }
        $oldAssets = WebsiteAsset::all();
        $newPaths = [];
        try {
            DB::transaction(function () use ($request, &$data, &$newPaths) {
                foreach (SaveWebsiteContentRequest::IMAGES as $key => $path) {
                    if (! $request->hasFile('uploads.'.$key)) {
                        continue;
                    }
                    $stored = $request->file('uploads.'.$key)->store('website-images', 'local');
                    abort_unless($stored, 500, 'The website photo could not be stored.');
                    $newPaths[] = $stored;
                    $asset = WebsiteAsset::create(['path' => $stored]);
                    Arr::set($data, $path, $asset->publicUrl());
                }
                $row = WebsiteContent::whereKey(1)->lockForUpdate()->firstOrFail();
                $row->update(['content' => $data]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPaths);
            throw $exception;
        }
        $saved = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        foreach ($oldAssets as $asset) {
            if (! str_contains($saved, $asset->publicUrl().'"')) {
                $asset->delete();
                Storage::disk('local')->delete($asset->path);
            }
        }

        return back()->with('success', 'Website updated. Your changes are now visible to customers.');
    }

    public function image(WebsiteAsset $asset)
    {
        abort_unless(Storage::disk('local')->exists($asset->path), 404);

        return response()->file(Storage::disk('local')->path($asset->path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'public, max-age=86400']);
    }
}
