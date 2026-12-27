<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('receivables')) return;
        if (!Schema::hasColumn('receivables','notes')) Schema::table('receivables',fn(Blueprint $table)=>$table->text('notes')->nullable());
        if (!Schema::hasColumn('receivables','received_date')) Schema::table('receivables',fn(Blueprint $table)=>$table->date('received_date')->nullable());
    }
    public function down(): void { /* Existing receivable notes and dates must survive rollback. */ }
};
