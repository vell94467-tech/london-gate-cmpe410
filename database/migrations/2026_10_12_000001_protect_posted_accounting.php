<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        $error = "SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Posted accounting records are immutable';";
        foreach (['UPDATE', 'DELETE'] as $event) {
            $ref = $event === 'UPDATE' ? 'OLD' : 'OLD';
            DB::unprepared('CREATE TRIGGER acct_journals_'.strtolower($event)." BEFORE $event ON acct_journals FOR EACH ROW BEGIN IF $ref.status = 'posted' THEN $error END IF; END");
        }
        DB::unprepared("CREATE TRIGGER acct_journal_posting BEFORE UPDATE ON acct_journals FOR EACH ROW BEGIN
            IF NEW.status = 'posted' AND OLD.status <> 'posted' THEN
                IF (SELECT COUNT(*) FROM acct_journal_lines WHERE journal_id = NEW.id) < 2 OR
                   (SELECT COALESCE(SUM(debit),0) FROM acct_journal_lines WHERE journal_id = NEW.id) = 0 OR
                   (SELECT COALESCE(SUM(debit),0)-COALESCE(SUM(credit),0) FROM acct_journal_lines WHERE journal_id = NEW.id) <> 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Journal debits and credits must balance';
                END IF;
                IF EXISTS(SELECT 1 FROM acct_periods WHERE status='closed' AND NEW.date BETWEEN start AND end) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Accounting period is closed';
                END IF;
                IF EXISTS(SELECT 1 FROM acct_journal_lines l JOIN acct_accounts a ON a.id=l.account_id WHERE l.journal_id=NEW.id AND (a.currency<>NEW.currency OR a.active=0 OR (l.debit>0 AND l.credit>0))) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid journal account or line';
                END IF;
            END IF;
        END");
        foreach (['INSERT', 'UPDATE', 'DELETE'] as $event) {
            $ref = $event === 'INSERT' ? 'NEW' : 'OLD';
            $extra = $event === 'UPDATE' ? " OR (SELECT status FROM acct_journals WHERE id=NEW.journal_id)='posted'" : '';
            DB::unprepared('CREATE TRIGGER acct_lines_'.strtolower($event)." BEFORE $event ON acct_journal_lines FOR EACH ROW BEGIN IF (SELECT status FROM acct_journals WHERE id=$ref.journal_id)='posted' $extra THEN $error END IF; END");
        }
        foreach (['acct_documents' => ['number', 'kind', 'party_id', 'source_id', 'date', 'due_date', 'currency', 'notes', 'subtotal', 'discount', 'tax', 'total', 'snapshot', 'created_by', 'posted_by', 'posted_at', 'journal_id'],
            'acct_payments' => ['number', 'kind', 'party_id', 'date', 'currency', 'amount', 'unallocated', 'parts', 'notes', 'journal_id', 'created_by']] as $table => $fields) {
            $same = implode(' AND ', array_map(fn ($f) => "(NEW.$f <=> OLD.$f)", $fields));
            DB::unprepared("CREATE TRIGGER {$table}_immutable BEFORE UPDATE ON $table FOR EACH ROW BEGIN
                IF OLD.status='reversed' THEN $error END IF;
                IF OLD.status='posted' AND NOT (NEW.status='reversed' AND ($same) AND NEW.reversal_reason IS NOT NULL AND
                    EXISTS(SELECT 1 FROM acct_journals WHERE id=NEW.reversal_journal_id AND reverses_id=OLD.journal_id AND status='posted')) THEN $error END IF;
            END");
            DB::unprepared("CREATE TRIGGER {$table}_delete BEFORE DELETE ON $table FOR EACH ROW BEGIN IF OLD.status IN ('posted','reversed') THEN $error END IF; END");
        }
        foreach (['acct_document_lines' => 'document_id', 'acct_installments' => 'document_id', 'acct_attachments' => 'document_id', 'acct_allocations' => 'payment_id'] as $table => $field) {
            $parent = $table === 'acct_allocations' ? 'acct_payments' : 'acct_documents';
            foreach (['INSERT', 'UPDATE', 'DELETE'] as $event) {
                $ref = $event === 'INSERT' ? 'NEW' : 'OLD';
                $extra = $event === 'UPDATE' ? " OR (SELECT status FROM $parent WHERE id=NEW.$field)<>'draft'" : '';
                DB::unprepared("CREATE TRIGGER {$table}_".strtolower($event)." BEFORE $event ON $table FOR EACH ROW BEGIN IF (SELECT status FROM $parent WHERE id=$ref.$field)<>'draft' $extra THEN $error END IF; END");
            }
        }
        foreach (['acct_credit_allocations', 'acct_audit', 'acct_periods'] as $table) {
            foreach (['UPDATE', 'DELETE'] as $event) {
                DB::unprepared("CREATE TRIGGER {$table}_".strtolower($event)." BEFORE $event ON $table FOR EACH ROW BEGIN $error END");
            }
        }
    }

    public function down(): void {}
};
