<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteAsset extends Model
{
    protected $fillable = ['path'];

    public function publicUrl(): string
    {
        return '/website-media/'.$this->id.'/image';
    }
}
