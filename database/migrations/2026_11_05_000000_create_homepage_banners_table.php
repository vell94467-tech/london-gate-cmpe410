<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_banners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('alt_text', 255);
            $table->string('asset_path')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        foreach (config('homepage.banner_defaults') as $order => $slide) {
            DB::table('homepage_banners')->insert([
                'name' => $slide['name'], 'alt_text' => $slide['alt'], 'asset_path' => $slide['image'],
                'sort_order' => $order, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_banners');
    }
};
