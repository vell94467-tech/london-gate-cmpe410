<?php

namespace Tests\Feature;

use App\Accounting\Documents;
use App\Accounting\Ledger;
use App\Accounting\Money;
use App\Accounting\Payments;
use App\Accounting\Reports;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BusinessAccountingTest extends TestCase
{
    private User $admin;

    private int $customer;

    private int $supplier;

    private Ledger $ledger;

    private Documents $docs;

    private Payments $payments;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-12 12:00:00');
        Schema::create('users', function (Blueprint $t) {
            $t->increments('id');
            $t->string('username')->unique();
            $t->string('password');
            $t->string('full_name');
            $t->string('email')->nullable();
            $t->string('role')->default('staff');
        });
        foreach (['customers' => 'name', 'suppliers' => 'company_name'] as $table => $name) {
            Schema::create($table, function (Blueprint $t) use ($name) {
                $t->increments('id');
                $t->string($name);
                foreach (['phone', 'address', 'email', 'notes'] as $field) {
                    $t->text($field)->nullable();
                }
            });
        }
        $migration = require database_path('migrations/2026_10_12_000000_create_business_accounting.php');
        $migration->up();
        $this->admin = User::create(['username' => 'admin', 'full_name' => 'Administrator', 'password' => Hash::make('accounting-test-password'), 'role' => 'admin', 'accounting_role' => 'super_admin']);
        $this->actingAs($this->admin);
        $this->customer = DB::table('acct_parties')->insertGetId(['kind' => 'customer', 'name' => 'Customer One', 'created_at' => now(), 'updated_at' => now()]);
        $this->supplier = DB::table('acct_parties')->insertGetId(['kind' => 'supplier', 'name' => 'Supplier One', 'created_at' => now(), 'updated_at' => now()]);
        $this->ledger = app(Ledger::class);
        $this->docs = app(Documents::class);
        $this->payments = app(Payments::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function draft(array $override = []): int
    {
        return $this->docs->save(array_replace(['kind' => 'invoice', 'party_id' => $this->customer, 'date' => '2026-10-11', 'due_date' => '2026-10-11', 'currency' => 'USD', 'discount' => '0', 'notes' => 'Test invoice',
            'lines' => [['description' => 'Consulting', 'quantity' => 1, 'unit_price' => '100', 'tax_rate' => '0']]], $override), $this->admin->id);
    }

    private function receipt(array $override = []): int
    {
        return $this->payments->post(array_replace(['kind' => 'customer_receipt', 'party_id' => $this->customer, 'date' => '2026-10-12', 'currency' => 'USD', 'parts' => [['account_id' => $this->ledger->account('cash', 'USD'), 'amount' => '100']], 'allocations' => []], $override), $this->admin->id);
    }

    private function rejects(callable $call, string $key): void
    {
        try {
            $call();
            $this->fail('Expected rejection for '.$key);
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($key, $e->errors());
        }
    }

    private function balanced(): void
    {
        foreach (DB::table('acct_journals')->where('status', 'posted')->get() as $j) {
            $q = DB::table('acct_journal_lines')->where('journal_id', $j->id);
            $this->assertSame((int) (clone $q)->sum('debit'), (int) (clone $q)->sum('credit'));
        }
    }

    public function test_invoice_posts_exact_accrual_revenue_tax_and_debt_without_cash(): void
    {
        $id = $this->draft(['discount' => '10', 'lines' => [['description' => 'Service', 'quantity' => 3, 'unit_price' => '40.25', 'tax_rate' => '5']]]);
        $this->docs->post($id, $this->admin->id);
        $doc = DB::table('acct_documents')->find($id);
        $this->assertSame(11629, (int) $doc->total); // 120.75 - 10 + 5.54
        $this->assertSame(11629, $this->docs->balance($id));
        $report = app(Reports::class)->financial('USD', '2026-10-01', '2026-10-12');
        $this->assertSame(11075, $report['revenue']);
        $this->assertSame(0, $report['cash_movement']);
        $this->assertSame(0, $report['balance_difference']);
        $this->balanced();
    }

    public function test_split_payment_allocates_across_invoices_and_blocks_overpayment(): void
    {
        $a = $this->draft();
        $b = $this->draft();
        $this->docs->post($a, $this->admin->id);
        $this->docs->post($b, $this->admin->id);
        $this->receipt(['parts' => [['account_id' => $this->ledger->account('cash', 'USD'), 'amount' => '40'], ['account_id' => $this->ledger->account('bank', 'USD'), 'amount' => '80']],
            'allocations' => [['document_id' => $a, 'amount' => '100'], ['document_id' => $b, 'amount' => '20']]]);
        $this->assertSame(0, $this->docs->balance($a));
        $this->assertSame(8000, $this->docs->balance($b));
        $this->rejects(fn () => $this->receipt(['allocations' => [['document_id' => $b, 'amount' => '100']]]), 'allocations');
        $this->assertSame(1, DB::table('acct_payments')->count());
        $this->balanced();
    }

    public function test_deposit_can_be_applied_and_refunded_but_consumed_deposit_cannot_be_reversed(): void
    {
        $payment = $this->receipt();
        $id = $this->draft(['lines' => [['description' => 'Service', 'quantity' => 1, 'unit_price' => '60', 'tax_rate' => '0']]]);
        $this->docs->post($id, $this->admin->id);
        $apply = $this->receipt(['kind' => 'customer_apply', 'parts' => [], 'allocations' => [['document_id' => $id, 'amount' => '60']]]);
        $this->assertSame(4000, $this->ledger->deposit($this->customer, 'customer', 'USD'));
        $this->assertSame(0, $this->docs->balance($id));
        $this->rejects(fn () => $this->payments->reverse($payment, '2026-10-12', 'Correct mistaken deposit', $this->admin->id), 'reason');
        $this->receipt(['kind' => 'customer_refund', 'parts' => [['account_id' => $this->ledger->account('cash', 'USD'), 'amount' => '40']]]);
        $this->assertSame(0, $this->ledger->deposit($this->customer, 'customer', 'USD'));
        $this->rejects(fn () => $this->receipt(['kind' => 'customer_refund']), 'amount');
        $this->balanced();
    }

    public function test_supplier_bills_advances_and_partial_payments_remain_separate_from_receivables(): void
    {
        $bill = $this->draft(['kind' => 'bill', 'party_id' => $this->supplier]);
        $this->docs->post($bill, $this->admin->id);
        $this->receipt(['kind' => 'supplier_payment', 'party_id' => $this->supplier, 'parts' => [['account_id' => $this->ledger->account('bank', 'USD'), 'amount' => '70']]]);
        $this->receipt(['kind' => 'supplier_apply', 'party_id' => $this->supplier, 'parts' => [], 'allocations' => [['document_id' => $bill, 'amount' => '50']]]);
        $this->assertSame(5000, $this->docs->balance($bill));
        $this->assertSame(2000, $this->ledger->deposit($this->supplier, 'supplier', 'USD'));
        $this->assertSame(0, $this->ledger->balance($this->ledger->account('receivable', 'USD'), $this->customer));
        $this->balanced();
    }

    public function test_product_bills_sales_and_credit_notes_post_stock_costs_and_returns(): void
    {
        DB::table('acct_company')->where('id', 1)->update(['inventory_enabled' => true, 'business_type' => 'both']);
        $item = DB::table('acct_items')->insertGetId(['sku' => 'SKU1', 'name' => 'Product', 'kind' => 'product', 'currency' => 'USD', 'sale_price' => 2000, 'created_at' => now(), 'updated_at' => now()]);
        $bill = $this->draft(['kind' => 'bill', 'party_id' => $this->supplier, 'lines' => [['item_id' => $item, 'description' => 'Product', 'quantity' => 10, 'unit_price' => '10', 'tax_rate' => '0']]]);
        $this->docs->post($bill, $this->admin->id);
        $invoice = $this->draft(['lines' => [['item_id' => $item, 'description' => 'Product', 'quantity' => 3, 'unit_price' => '20', 'tax_rate' => '0']]]);
        $this->docs->post($invoice, $this->admin->id);
        $original = DB::table('acct_document_lines')->where('document_id', $invoice)->first();
        $credit = $this->draft(['kind' => 'credit_note', 'source_id' => $invoice, 'lines' => [['source_line_id' => $original->id, 'description' => 'Returned product', 'quantity' => 1, 'unit_price' => '999', 'tax_rate' => '99']]]);
        $this->docs->post($credit, $this->admin->id);
        $stock = DB::table('acct_items')->find($item);
        $this->assertSame(8, (int) $stock->on_hand);
        $this->assertSame(8000, (int) $stock->stock_value);
        $this->assertSame(4000, $this->docs->balance($invoice));
        $this->assertSame(0, $this->docs->balance($credit));
        $report = app(Reports::class)->financial('USD', '2026-10-01', '2026-10-12');
        $this->assertSame(4000, $report['revenue']);
        $this->assertSame(2000, $report['profit']);
        $this->balanced();
    }

    public function test_paid_invoice_credit_can_be_refunded_without_over_refund_or_duplicate_return(): void
    {
        $id = $this->draft();
        $this->docs->post($id, $this->admin->id);
        $this->receipt(['allocations' => [['document_id' => $id, 'amount' => '100']]]);
        $line = DB::table('acct_document_lines')->where('document_id', $id)->first();
        $credit = $this->draft(['kind' => 'credit_note', 'source_id' => $id, 'lines' => [['source_line_id' => $line->id, 'description' => 'Service credit', 'quantity' => 1, 'unit_price' => '100', 'tax_rate' => '0']]]);
        $this->docs->post($credit, $this->admin->id);
        $this->assertSame(10000, $this->docs->balance($credit));
        $this->receipt(['kind' => 'customer_refund', 'allocations' => [['document_id' => $credit, 'amount' => '100']]]);
        $this->assertSame(0, $this->docs->balance($credit));
        $this->rejects(fn () => $this->receipt(['kind' => 'customer_refund', 'allocations' => [['document_id' => $credit, 'amount' => '1']]]), 'allocations');
        $this->rejects(fn () => $this->draft(['kind' => 'credit_note', 'source_id' => $id, 'lines' => [['source_line_id' => $line->id, 'description' => 'Duplicate', 'quantity' => 1, 'unit_price' => '100', 'tax_rate' => '0']]]), 'lines');
        $this->balanced();
    }

    public function test_posted_documents_are_immutable_and_corrections_keep_linked_original_journals(): void
    {
        $id = $this->draft();
        $this->docs->post($id, $this->admin->id);
        $original = DB::table('acct_documents')->find($id);
        $this->post('/admin/books/documents', ['id' => $id, 'kind' => 'invoice', 'party_id' => $this->customer, 'date' => '2026-10-11', 'currency' => 'USD', 'discount' => '0', 'lines' => [['description' => 'Tampered', 'quantity' => 1, 'unit_price' => '1', 'tax_rate' => '0']]])->assertSessionHasErrors('document');
        $this->docs->reverse($id, '2026-10-12', 'Correct duplicate posting', $this->admin->id);
        $current = DB::table('acct_documents')->find($id);
        $this->assertSame('reversed', $current->status);
        $this->assertSame($original->total, $current->total);
        $this->assertDatabaseHas('acct_journals', ['id' => $current->reversal_journal_id, 'reverses_id' => $original->journal_id]);
        $this->assertSame(0, $this->ledger->balance($this->ledger->account('receivable', 'USD'), $this->customer));
        $this->rejects(fn () => $this->docs->reverse($id, '2026-10-12', 'Reverse again', $this->admin->id), 'document');
        $this->balanced();
    }

    public function test_closed_periods_reject_postings_without_partial_mutations(): void
    {
        $id = $this->draft();
        $before = DB::table('acct_journals')->count();
        $this->post('/admin/books/periods', ['start' => '2026-10-01', 'end' => '2026-10-11', 'reason' => 'Month reviewed and approved'])->assertSessionHasNoErrors();
        $this->rejects(fn () => $this->docs->post($id, $this->admin->id), 'date');
        $this->assertSame($before, DB::table('acct_journals')->count());
        $this->assertSame('draft', DB::table('acct_documents')->find($id)->status);
        $this->post('/admin/books/periods', ['start' => '2026-10-10', 'end' => '2026-10-12', 'reason' => 'Overlapping period'])->assertSessionHasErrors('end');
    }

    public function test_manual_journals_reject_unbalanced_currency_and_control_account_entries(): void
    {
        $cash = $this->ledger->account('cash', 'USD');
        $capital = $this->ledger->account('capital', 'USD');
        $this->rejects(fn () => $this->ledger->post('2026-10-12', 'USD', 'manual', null, 'Unbalanced journal', [['account_id' => $cash, 'debit' => 1000], ['account_id' => $capital, 'credit' => 900]], $this->admin->id), 'lines');
        $this->rejects(fn () => $this->ledger->post('2026-10-12', 'USD', 'manual', null, 'Mixed currency journal', [['account_id' => $cash, 'debit' => 1000], ['account_id' => $this->ledger->account('capital', 'IQD'), 'credit' => 1000]], $this->admin->id), 'lines');
        $this->post('/admin/books/journals', ['date' => '2026-10-12', 'currency' => 'USD', 'description' => 'Unsupported control adjustment', 'lines' => [['account_id' => $this->ledger->account('receivable', 'USD'), 'party_id' => $this->customer, 'debit' => '10', 'credit' => '0'], ['account_id' => $capital, 'party_id' => null, 'debit' => '0', 'credit' => '10']]])->assertSessionHasErrors('lines');
        $this->assertSame(0, DB::table('acct_journals')->count());
    }

    public function test_installment_aging_applies_payments_to_the_earliest_due_installment(): void
    {
        $id = $this->draft(['date' => '2026-09-01', 'due_date' => '2026-09-01', 'installments' => [['due_date' => '2026-09-01', 'amount' => '40'], ['due_date' => '2026-11-01', 'amount' => '60']]]);
        $this->docs->post($id, $this->admin->id);
        $this->receipt(['parts' => [['account_id' => $this->ledger->account('cash', 'USD'), 'amount' => '20']], 'allocations' => [['document_id' => $id, 'amount' => '20']]]);
        $aged = app(Reports::class)->aged('customer', 'USD', '2026-10-12');
        $this->assertSame(2000, $aged['buckets']['31–60']);
        $this->assertSame(6000, $aged['buckets']['current']);
    }

    public function test_backend_permissions_and_cost_redaction_do_not_depend_on_hidden_buttons(): void
    {
        $employee = User::create(['username' => 'cashier', 'password' => Hash::make('test-password-cashier'), 'full_name' => 'Cashier', 'role' => 'staff', 'accounting_role' => 'employee']);
        $this->actingAs($employee);
        foreach (['/admin/books/reports', '/admin/books/journals', '/admin/books/settings', '/admin/books/documents?kind=bill', '/admin/visa_admin.php', '/admin/tickets/list.php'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/admin/books/users', [])->assertForbidden();
        $this->post('/admin/books/payments', ['kind' => 'customer_refund', 'party_id' => $this->customer, 'currency' => 'USD', 'date' => '2026-10-12', 'parts' => [], 'allocations' => []])->assertForbidden();
        $this->get('/admin/books')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Admin/Books/Dashboard')->where('report', null)->where('supplier', null));
        $this->get('/admin/books/items')->assertOk();
        DB::table('users')->where('id', $employee->id)->update(['accounting_role' => 'viewer']);
        $this->actingAs($employee->fresh());
        $this->post('/admin/books/documents', [])->assertForbidden();
        $this->post('/admin/books/parties', [])->assertForbidden();
        $this->get('/admin/books/documents')->assertOk();
    }

    public function test_document_actions_validate_fields_for_the_selected_action(): void
    {
        $id = $this->draft();
        $show = '/admin/books/documents/'.$id;
        $action = $show.'/action';

        $this->from($show)->post($action, ['action' => 'reverse', 'date' => '2026-10-13'])
            ->assertRedirect($show)->assertSessionHasErrors(['date', 'reason']);
        $this->from($show)->post($action, ['action' => 'allocate_credit'])
            ->assertRedirect($show)->assertSessionHasErrors(['document_id', 'amount']);
        $this->assertDatabaseHas('acct_documents', ['id' => $id, 'status' => 'draft']);

        $this->from($show)->post($action, ['action' => 'post'])
            ->assertRedirect($show)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('acct_documents', ['id' => $id, 'status' => 'posted']);
    }

    public function test_visa_service_confirmation_uses_the_signed_in_admin_password(): void
    {
        $service = '/admin/visas/services.php?action=new';
        $confirm = '/admin/visas/services/confirm-password?action=new';

        $this->from($service)->post($confirm, ['password' => 'wrong-password'])
            ->assertRedirect($service)->assertSessionHasErrors('password')
            ->assertSessionMissing('visa_password_confirmed_at');
        $this->from($service)->post($confirm, ['password' => 'accounting-test-password'])
            ->assertRedirect($service)->assertSessionHas('visa_password_confirmed_at');

        $employee = User::create([
            'username' => 'visa-staff-test',
            'full_name' => 'Test Staff',
            'password' => Hash::make('employee-test-password'),
            'role' => 'staff',
            'accounting_role' => 'employee',
        ]);
        $this->actingAs($employee)->post($confirm, ['password' => 'employee-test-password'])
            ->assertForbidden();
    }

    public function test_opening_balances_post_to_equity_are_payable_and_do_not_become_revenue(): void
    {
        $this->post('/admin/books/parties/'.$this->customer.'/opening', ['date' => '2026-10-01', 'currency' => 'USD', 'amount' => '300', 'direction' => 'debt', 'reason' => 'Imported opening customer debt'])->assertSessionHasNoErrors();
        $id = DB::table('acct_documents')->value('id');
        $this->assertSame(30000, $this->docs->balance($id));
        $this->receipt(['allocations' => [['document_id' => $id, 'amount' => '100']]]);
        $this->assertSame(20000, $this->docs->balance($id));
        $report = app(Reports::class)->financial('USD', '2026-10-01', '2026-10-12');
        $this->assertSame(0, $report['revenue']);
        $this->assertSame(0, $report['balance_difference']);
        $this->balanced();
    }

    public function test_pdf_exports_are_real_pdf_files_and_print_layout_supports_rtl(): void
    {
        $id = $this->draft();
        $this->docs->post($id, $this->admin->id);
        $this->get('/admin/books/documents/'.$id.'/print?pdf=1')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->withSession(['locale' => 'ckb'])->get('/admin/books/documents/'.$id.'/print')->assertOk()->assertSee('dir="rtl"', false)->assertSee('پسووڵە');
        $this->withSession(['locale' => 'ar'])->get('/admin/books/parties/'.$this->customer.'/statement?pdf=1')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_large_discount_allocation_is_exact_and_whole_numbers_hide_trailing_zeros(): void
    {
        $this->assertSame(250000000000, Money::proportion(500000000000, 500000000000, 1000000000000));
        $id = $this->draft(['discount' => '5000000000', 'lines' => [['description' => 'A', 'quantity' => 1, 'unit_price' => '5000000000', 'tax_rate' => '0'], ['description' => 'B', 'quantity' => 1, 'unit_price' => '4999999999', 'tax_rate' => '0']]]);
        $this->assertSame(499999999900, (int) DB::table('acct_documents')->find($id)->total);
        $this->assertSame('85', Money::format(8500));
        $this->assertSame('85.5', Money::format(8550));
        $this->assertSame('-85.05', Money::format(-8505));
    }

    public function test_purchase_returns_book_the_difference_between_purchase_price_and_average_stock_cost(): void
    {
        DB::table('acct_company')->where('id', 1)->update(['inventory_enabled' => true, 'business_type' => 'both']);
        $item = DB::table('acct_items')->insertGetId(['sku' => 'AVG', 'name' => 'Average cost product', 'kind' => 'product', 'currency' => 'USD', 'sale_price' => 3000, 'created_at' => now(), 'updated_at' => now()]);
        $first = $this->draft(['kind' => 'bill', 'party_id' => $this->supplier, 'lines' => [['item_id' => $item, 'description' => 'First batch', 'quantity' => 10, 'unit_price' => '10', 'tax_rate' => '0']]]);
        $this->docs->post($first, $this->admin->id);
        $second = $this->draft(['kind' => 'bill', 'party_id' => $this->supplier, 'lines' => [['item_id' => $item, 'description' => 'Second batch', 'quantity' => 5, 'unit_price' => '20', 'tax_rate' => '0']]]);
        $this->docs->post($second, $this->admin->id);
        $line = DB::table('acct_document_lines')->where('document_id', $first)->first();
        $return = $this->draft(['kind' => 'purchase_return', 'party_id' => $this->supplier, 'source_id' => $first, 'lines' => [['source_line_id' => $line->id, 'description' => 'Return first batch', 'quantity' => 5, 'unit_price' => '10', 'tax_rate' => '0']]]);
        $this->docs->post($return, $this->admin->id);
        $item = DB::table('acct_items')->find($item);
        $this->assertSame(10, (int) $item->on_hand);
        $this->assertSame(13334, (int) $item->stock_value);
        $this->assertSame(1666, $this->ledger->balance($this->ledger->account('inventory_variance', 'USD')));
        $this->assertSame(5000, $this->docs->balance($first));
        $this->balanced();
    }

    public function test_expenses_use_the_selected_real_bank_account_and_are_fully_settled(): void
    {
        $id = $this->draft(['kind' => 'expense', 'party_id' => null, 'lines' => [['description' => 'Office utilities', 'quantity' => 1, 'unit_price' => '40', 'tax_rate' => '10']]]);
        $this->docs->post($id, $this->admin->id, $this->ledger->account('bank', 'USD'));
        $this->assertSame(0, $this->docs->balance($id));
        $this->assertSame(-4400, $this->ledger->balance($this->ledger->account('bank', 'USD')));
        $this->assertSame(4000, $this->ledger->balance($this->ledger->account('operating', 'USD')));
        $this->assertSame(400, $this->ledger->balance($this->ledger->account('input_tax', 'USD')));
        $this->balanced();
    }

    public function test_insufficient_stock_rejects_posting_and_rolls_back_every_line(): void
    {
        DB::table('acct_company')->where('id', 1)->update(['inventory_enabled' => true, 'business_type' => 'both']);
        $item = DB::table('acct_items')->insertGetId(['sku' => 'LOW', 'name' => 'Low stock', 'kind' => 'product', 'currency' => 'USD', 'sale_price' => 2000, 'on_hand' => 0, 'stock_value' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $this->docs->adjustStock(['item_id' => $item, 'date' => '2026-10-11', 'quantity' => 2, 'unit_cost' => '10', 'reason' => 'Initial stock count'], $this->admin->id);
        $id = $this->draft(['lines' => [['item_id' => $item, 'description' => 'First line', 'quantity' => 1, 'unit_price' => '20', 'tax_rate' => '0'], ['item_id' => $item, 'description' => 'Second line', 'quantity' => 2, 'unit_price' => '20', 'tax_rate' => '0']]]);
        $this->rejects(fn () => $this->docs->post($id, $this->admin->id), 'inventory');
        $this->assertSame(2, (int) DB::table('acct_items')->find($item)->on_hand);
        $this->assertSame(1, DB::table('acct_stock_movements')->count());
        $this->assertSame('draft', DB::table('acct_documents')->find($id)->status);
        $this->balanced();
    }

    public function test_opening_balances_can_be_corrected_through_reversal_and_replaced(): void
    {
        $payload = ['date' => '2026-10-01', 'currency' => 'USD', 'amount' => '300', 'direction' => 'debt', 'reason' => 'Original opening balance'];
        $this->post('/admin/books/parties/'.$this->customer.'/opening', $payload)->assertSessionHasNoErrors();
        $journal = DB::table('acct_journals')->where('source_type', 'opening')->value('id');
        $this->post('/admin/books/journals/'.$journal.'/reverse', ['date' => '2026-10-12', 'reason' => 'Correct opening amount'])->assertSessionHasNoErrors();
        $this->post('/admin/books/parties/'.$this->customer.'/opening', array_replace($payload, ['amount' => '200']))->assertSessionHasNoErrors();
        $this->assertSame(20000, $this->ledger->balance($this->ledger->account('receivable', 'USD'), $this->customer));
        $this->balanced();
    }

    public function test_payments_require_matching_currency_party_and_cash_account(): void
    {
        $id = $this->draft();
        $this->docs->post($id, $this->admin->id);
        $this->rejects(fn () => $this->receipt(['parts' => [['account_id' => $this->ledger->account('cash', 'IQD'), 'amount' => '100']]]), 'parts');
        $this->rejects(fn () => $this->receipt(['parts' => [['account_id' => $this->ledger->account('receivable', 'USD'), 'amount' => '100']]]), 'parts');
        $this->rejects(fn () => $this->receipt(['party_id' => $this->supplier, 'allocations' => [['document_id' => $id, 'amount' => '100']]]), 'party_id');
        $this->assertSame(0, DB::table('acct_payments')->count());
    }

    public function test_partial_returns_preserve_discount_tax_rounding_and_require_a_reason(): void
    {
        $invoice = $this->draft(['discount' => '1', 'lines' => [['description' => 'Service', 'quantity' => 3, 'unit_price' => '10', 'tax_rate' => '5']]]);
        $this->docs->post($invoice, $this->admin->id);
        $source = DB::table('acct_document_lines')->where('document_id', $invoice)->first();
        $payload = ['kind' => 'credit_note', 'source_id' => $invoice, 'notes' => '', 'lines' => [['source_line_id' => $source->id, 'description' => 'Returned service', 'quantity' => 1, 'unit_price' => '10', 'tax_rate' => '5']]];
        $this->rejects(fn () => $this->draft($payload), 'notes');
        $first = $this->draft(array_replace($payload, ['notes' => 'Partial service cancellation']));
        $this->docs->post($first, $this->admin->id);
        $this->assertSame(2, (int) $this->docs->returnLines($invoice)->first()->remaining_quantity);
        $payload['lines'][0]['quantity'] = 2;
        $second = $this->draft(array_replace($payload, ['notes' => 'Remaining service cancellation']));
        $this->docs->post($second, $this->admin->id);
        $credits = DB::table('acct_documents')->whereIn('id', [$first, $second]);
        $this->assertSame(3000, (int) (clone $credits)->sum('subtotal'));
        $this->assertSame(100, (int) (clone $credits)->sum('discount'));
        $this->assertSame(145, (int) (clone $credits)->sum('tax'));
        $this->assertSame(3045, (int) (clone $credits)->sum('total'));
        $this->assertSame(0, $this->docs->balance($invoice));
        $this->assertSame(0, (int) $this->docs->returnLines($invoice)->first()->remaining_quantity);
        $this->get('/admin/books/documents/'.$invoice)->assertInertia(fn (Assert $p) => $p->where('document.returnable', false));
        $this->balanced();
    }

    public function test_cashier_invoice_sources_and_items_do_not_expose_costs_and_public_catalogue_hides_supplier_prices(): void
    {
        $id = $this->draft();
        $this->docs->post($id, $this->admin->id);
        $employee = User::create(['username' => 'staff2', 'full_name' => 'Staff Two', 'role' => 'staff', 'accounting_role' => 'employee', 'password' => Hash::make('staff-test-password')]);
        $this->actingAs($employee);
        $this->get('/admin/books/documents/create?kind=invoice&source='.$id)->assertOk()->assertInertia(fn (Assert $p) => $p->missing('source.lines.0.cost'));
        $this->get('/admin/books/documents/'.$id)->assertOk()->assertInertia(fn (Assert $p) => $p->missing('document.lines.0.cost'));
        $this->get('/customer/visas_data.json')->assertOk()->assertDontSee('coPrice')->assertDontSee('cost_price');
    }
}
