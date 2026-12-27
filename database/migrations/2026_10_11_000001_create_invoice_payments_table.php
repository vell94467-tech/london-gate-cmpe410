<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('invoice_payments')) return;
        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            // Original invoice IDs are signed INTs; retain compatibility without a mismatched FK type.
            $table->integer('invoice_id')->index();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3);
            $table->string('payment_method', 30);
            $table->date('payment_date');
            $table->string('reference', 150)->nullable();
            $table->integer('recorded_by')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }
    public function down(): void { Schema::dropIfExists('invoice_payments'); }
};
