<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('supplier_payments') && !Schema::hasColumn('supplier_payments','payment_method'))
            Schema::table('supplier_payments',fn(Blueprint $table)=>$table->string('payment_method',30)->nullable());
    }
    public function down(): void { /* Retain recorded payment methods. */ }
};
