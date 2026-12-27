<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('acct_payments',fn(Blueprint $t)=>$t->string('status',12)->default('draft')->change());
        if(DB::getDriverName()!=='mysql') return;
        foreach(['acct_journals','acct_documents','acct_payments'] as $table) DB::unprepared("CREATE TRIGGER {$table}_insert_draft BEFORE INSERT ON $table FOR EACH ROW BEGIN IF NEW.status<>'draft' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Create a draft before posting'; END IF; END");
        foreach(['UPDATE','DELETE'] as $event) DB::unprepared("CREATE TRIGGER acct_stock_".strtolower($event)." BEFORE $event ON acct_stock_movements FOR EACH ROW BEGIN IF OLD.journal_id IS NOT NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Posted stock movements are immutable'; END IF; END");
    }
    public function down(): void {}
};
