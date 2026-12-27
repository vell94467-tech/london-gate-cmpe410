<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class HomepageBanner extends Model
{
    protected $fillable = ['name', 'alt_text', 'asset_path', 'image_path', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function slide(): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'alt' => $this->alt_text,
            'image' => $this->image_path
                ? '/banners/'.$this->id.'/image?v='.substr(sha1($this->image_path), 0, 12)
                : $this->asset_path,
        ];
    }

    public static function publicSlides(): array
    {
        if (! Schema::hasTable('homepage_banners')) {
            return config('homepage.banner_defaults');
        }

        $slides = static::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()->map->slide()->all();

        return $slides ?: [config('homepage.banner_defaults.0')];
    }
}
