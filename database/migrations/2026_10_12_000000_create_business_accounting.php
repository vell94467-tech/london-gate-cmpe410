<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'accounting_role')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('accounting_role', 30)->default('employee'));
            DB::table('users')->where('role', 'admin')->update(['accounting_role' => 'super_admin']);
        }
        Schema::create('acct_company', function (Blueprint $t) {
            $t->id();
            $t->string('name')->default('London Gate');
            $t->string('phone')->nullable();
            $t->text('address')->nullable();
            $t->text('invoice_footer')->nullable();
            $t->string('logo')->nullable();
            $t->string('locale', 10)->default('en');
            $t->string('business_type', 20)->default('services');
            $t->boolean('inventory_enabled')->default(false);
            $t->unsignedTinyInteger('financial_year_month')->default(1);
            $t->string('number_prefix', 12)->default('LG');
            $t->unsignedBigInteger('next_number')->default(1);
            $t->unsignedInteger('default_tax_bps')->default(0);
            $t->unsignedInteger('payment_terms_days')->default(30);
        });
        DB::table('acct_company')->insert(['id' => 1, 'name' => 'London Gate']);
        Schema::create('acct_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 25);
            $t->string('name');
            $t->string('type', 20);
            $t->string('category', 30);
            $t->string('currency', 3);
            $t->boolean('system')->default(false);
            $t->boolean('active')->default(true);
            $t->unique(['code', 'currency']);
        });
        $accounts = [
            ['1000', 'Cash', 'asset', 'cash'], ['1010', 'Bank', 'asset', 'bank'], ['1100', 'Accounts receivable', 'asset', 'receivable'],
            ['1200', 'Inventory', 'asset', 'inventory'], ['1300', 'Supplier advances', 'asset', 'supplier_advance'], ['1400', 'Input tax', 'asset', 'input_tax'],
            ['2000', 'Accounts payable', 'liability', 'payable'], ['2100', 'Customer deposits', 'liability', 'customer_deposit'], ['2200', 'Output tax', 'liability', 'output_tax'],
            ['3000', 'Owner capital', 'equity', 'capital'], ['3100', 'Opening balance equity', 'equity', 'opening'], ['3200', 'Retained earnings', 'equity', 'retained'],
            ['4000', 'Product sales', 'revenue', 'product_sales'], ['4100', 'Service revenue', 'revenue', 'service_sales'],
            ['5000', 'Cost of sales', 'cost_of_sales', 'cogs'], ['5100', 'Inventory variance', 'expense', 'inventory_variance'],
            ['6000', 'Operating expenses', 'expense', 'operating'], ['6010', 'Purchased services', 'expense', 'purchases'],
        ];
        foreach (['USD', 'IQD'] as $currency) {
            foreach ($accounts as [$code,$name,$type,$category]) {
                DB::table('acct_accounts')->insert(compact('code', 'name', 'type', 'category', 'currency') + ['system' => true]);
            }
        }
        Schema::create('acct_parties', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 10);
            $t->string('name');
            $t->string('phone', 50)->nullable();
            $t->text('address')->nullable();
            $t->string('email')->nullable();
            $t->text('notes')->nullable();
            $t->integer('legacy_id')->nullable();
            $t->timestamps();
            $t->unique(['kind', 'legacy_id']);
        });
        foreach (['customers' => ['customer', 'name'], 'suppliers' => ['supplier', 'company_name']] as $table => [$kind,$name]) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (DB::table($table)->get() as $party) {
                DB::table('acct_parties')->insert([
                    'kind' => $kind, 'name' => $party->{$name}, 'phone' => $party->phone, 'address' => $party->address, 'email' => $party->email,
                    'notes' => $party->notes, 'legacy_id' => $party->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        Schema::create('acct_items', function (Blueprint $t) {
            $t->id();
            $t->string('sku', 60)->unique();
            $t->string('name');
            $t->string('kind', 10);
            $t->string('currency', 3);
            $t->unsignedBigInteger('sale_price')->default(0);
            $t->unsignedBigInteger('on_hand')->default(0);
            $t->unsignedBigInteger('stock_value')->default(0);
            $t->unsignedInteger('reorder_level')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::create('acct_documents', function (Blueprint $t) {
            $t->id();
            $t->string('number', 50)->unique();
            $t->string('kind', 25);
            $t->string('status', 12)->default('draft');
            $t->foreignId('party_id')->nullable()->constrained('acct_parties');
            $t->foreignId('source_id')->nullable()->constrained('acct_documents');
            $t->date('date');
            $t->date('due_date')->nullable();
            $t->string('currency', 3);
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('subtotal');
            $t->unsignedBigInteger('discount')->default(0);
            $t->unsignedBigInteger('tax')->default(0);
            $t->unsignedBigInteger('total');
            $t->json('snapshot')->nullable();
            $t->integer('created_by');
            $t->integer('posted_by')->nullable();
            $t->timestamp('posted_at')->nullable();
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->unsignedBigInteger('reversal_journal_id')->nullable();
            $t->text('reversal_reason')->nullable();
            $t->timestamps();
            $t->index(['status', 'kind', 'date']);
        });
        Schema::create('acct_document_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained('acct_documents');
            $t->foreignId('item_id')->nullable()->constrained('acct_items');
            $t->foreignId('source_line_id')->nullable()->constrained('acct_document_lines');
            $t->string('description');
            $t->string('kind', 10);
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('unit_price');
            $t->unsignedBigInteger('net');
            $t->unsignedInteger('tax_bps')->default(0);
            $t->unsignedBigInteger('tax')->default(0);
            $t->unsignedBigInteger('cost')->default(0);
        });
        Schema::create('acct_installments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained('acct_documents');
            $t->date('due_date');
            $t->unsignedBigInteger('amount');
        });
        Schema::create('acct_journals', function (Blueprint $t) {
            $t->id();
            $t->string('number', 50)->unique();
            $t->date('date');
            $t->string('currency', 3);
            $t->string('status', 12)->default('draft');
            $t->string('source_type', 30);
            $t->unsignedBigInteger('source_id')->nullable();
            $t->text('description');
            $t->foreignId('reverses_id')->nullable()->unique()->constrained('acct_journals');
            $t->integer('created_by');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['date', 'currency']);
        });
        Schema::create('acct_journal_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('journal_id')->constrained('acct_journals');
            $t->foreignId('account_id')->constrained('acct_accounts');
            $t->foreignId('party_id')->nullable()->constrained('acct_parties');
            $t->unsignedBigInteger('debit')->default(0);
            $t->unsignedBigInteger('credit')->default(0);
            $t->string('description')->nullable();
        });
        Schema::create('acct_payments', function (Blueprint $t) {
            $t->id();
            $t->string('number', 50)->unique();
            $t->string('kind', 25);
            $t->foreignId('party_id')->constrained('acct_parties');
            $t->date('date');
            $t->string('currency', 3);
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('unallocated')->default(0);
            $t->string('status', 12)->default('posted');
            $t->json('parts');
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('journal_id');
            $t->unsignedBigInteger('reversal_journal_id')->nullable();
            $t->text('reversal_reason')->nullable();
            $t->integer('created_by');
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('acct_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained('acct_payments');
            $t->foreignId('document_id')->constrained('acct_documents');
            $t->unsignedBigInteger('amount');
            $t->unique(['payment_id', 'document_id']);
        });
        Schema::create('acct_credit_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('credit_id')->constrained('acct_documents');
            $t->foreignId('document_id')->constrained('acct_documents');
            $t->unsignedBigInteger('amount');
            $t->integer('created_by');
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('acct_stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('item_id')->constrained('acct_items');
            $t->unsignedBigInteger('document_id')->nullable();
            $t->unsignedBigInteger('line_id')->nullable();
            $t->unsignedBigInteger('journal_id')->nullable();
            $t->integer('quantity');
            $t->bigInteger('value');
            $t->date('date');
            $t->text('reason');
            $t->integer('created_by');
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('acct_periods', function (Blueprint $t) {
            $t->id();
            $t->date('start');
            $t->date('end');
            $t->string('status', 12)->default('closed');
            $t->integer('closed_by');
            $t->text('reason');
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('acct_audit', function (Blueprint $t) {
            $t->id();
            $t->integer('user_id');
            $t->string('action', 50);
            $t->string('entity_type', 30);
            $t->unsignedBigInteger('entity_id');
            $t->text('reason');
            $t->json('details')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('acct_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('document_id')->constrained('acct_documents');
            $t->string('name');
            $t->string('path');
            $t->integer('created_by');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        // Preserve accounting records. Rollbacks require an explicit restore plan.
    }
};
