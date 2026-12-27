<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class WebsiteContent extends Model
{
    protected $fillable = ['content'];

    protected function casts(): array
    {
        return ['content' => 'array'];
    }

    public static function current(): array
    {
        $defaults = config('website');
        if (! Schema::hasTable('website_contents')) {
            return $defaults;
        }

        return array_replace_recursive($defaults, static::find(1)?->content ?? []);
    }
}
