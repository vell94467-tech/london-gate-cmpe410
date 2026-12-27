<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_contents', function (Blueprint $table) {
            $table->id();
            $table->json('content');
            $table->timestamps();
        });
        Schema::create('website_assets', function (Blueprint $table) {
            $table->id();
            $table->string('path');
            $table->timestamps();
        });
        DB::table('website_contents')->insert(['id' => 1, 'content' => json_encode(config('website'), JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('website_contents');
        Schema::dropIfExists('website_assets');
    }
};
