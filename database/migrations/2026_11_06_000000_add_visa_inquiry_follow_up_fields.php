<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visa_requests', function (Blueprint $table) {
            $table->string('catalogue_id', 80)->nullable();
            $table->string('catalogue_name', 150)->nullable();
            $table->string('catalogue_type', 150)->nullable();
            $table->string('follow_up_status', 20)->default('new')->index();
            $table->text('follow_up_notes')->nullable();
            $table->timestamp('followed_up_at')->nullable();
            $table->unsignedInteger('followed_up_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('visa_requests', function (Blueprint $table) {
            $table->dropIndex(['follow_up_status']);
            $table->dropColumn(['catalogue_id', 'catalogue_name', 'catalogue_type', 'follow_up_status', 'follow_up_notes', 'followed_up_at', 'followed_up_by']);
        });
    }
};
