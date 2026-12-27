<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountingReport;
use App\Services\InvoiceAmounts;
use App\Services\InvoiceData;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users',function(Blueprint $table){$table->id();$table->string('username');$table->string('password');$table->string('full_name');$table->string('role');});
        Schema::create('customers',function(Blueprint $table){$table->id();$table->string('name');$table->string('phone')->nullable();$table->string('email')->nullable();$table->string('address')->nullable();});
        Schema::create('invoices',function(Blueprint $table){$table->id();$table->string('invoice_number')->unique();$table->integer('customer_id')->nullable();$table->date('invoice_date');$table->date('due_date')->nullable();foreach(['subtotal','discount','total'] as $field)$table->decimal($field,12,2);$table->string('currency');$table->string('status');$table->text('notes')->nullable();});
        Schema::create('invoice_items',function(Blueprint $table){$table->id();$table->integer('invoice_id');$table->string('description');$table->integer('quantity');$table->decimal('unit_price',12,2);$table->decimal('total',12,2);});
        (require database_path('migrations/2026_10_11_000001_create_invoice_payments_table.php'))->up();
        foreach(['tickets','visas','hotels','transfers'] as $name)Schema::create($name,function(Blueprint $table){$table->id();$table->decimal('sale_price',12,2);$table->decimal('cost_price',12,2);$table->string('currency');$table->date('date')->nullable();$table->timestamp('created_at')->nullable();});
        Schema::create('expenses',function(Blueprint $table){$table->id();$table->decimal('amount',12,2);$table->string('currency');$table->date('date');$table->string('description')->nullable();});
        foreach(['payments','supplier_payments'] as $name)Schema::create($name,function(Blueprint $table){$table->id();$table->decimal('amount',12,2);$table->string('currency');$table->date('payment_date');$table->string('notes')->nullable();});
        $user=User::create(['username'=>'finance-admin','password'=>'unused','full_name'=>'Finance Admin','role'=>'admin']);
        $this->actingAs($user);
        DB::table('customers')->insert(['id'=>1,'name'=>'Test Customer','email'=>'test@example.com']);
    }

    private function payload(): array
    {
        return ['customer_id'=>1,'invoice_date'=>now()->toDateString(),'due_date'=>now()->addDays(10)->toDateString(),'currency'=>'USD','status'=>'unpaid','discount'=>'0.10','notes'=>'Test invoice',
            'items'=>[['description'=>'First service','quantity'=>3,'unit_price'=>'0.10'],['description'=>'Second service','quantity'=>1,'unit_price'=>'10.25']]];
    }

    public function test_legacy_ticket_form_rejects_invalid_values_before_writing(): void
    {
        $page = '/admin/tickets/create.php';

        $this->from($page)->post($page, [
            'date' => 'invalid-date',
            'passenger_name' => ['invalid'],
            'sale_price' => '-1',
        ])->assertRedirect($page)->assertSessionHasErrors(['date', 'passenger_name', 'sale_price']);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_invoice_totals_are_calculated_on_server_with_exact_decimal_arithmetic(): void
    {
        $this->post('/admin/invoices/create.php',[...$this->payload(),'subtotal'=>999,'total'=>999])->assertSessionHasNoErrors()->assertRedirect('/admin/invoices/preview.php?id=1');
        $this->assertDatabaseHas('invoices',['subtotal'=>'10.55','discount'=>'0.10','total'=>'10.45','invoice_number'=>'LG-'.now()->year.'-000001']);
        $this->assertDatabaseHas('invoice_items',['description'=>'First service','total'=>'0.30']);
        $this->get('/admin/invoices/preview.php?id=1')->assertOk()->assertInertia(fn(Assert $page)=>$page->component('Admin/Invoices/Show')->where('invoice.balance','10.45'));
    }

    public function test_invalid_discount_quantity_and_extra_item_keys_do_not_create_records(): void
    {
        $data=$this->payload();$data['discount']='100';
        $this->post('/admin/invoices/create.php',$data)->assertSessionHasErrors('discount');
        $data=$this->payload();$data['items'][0]['quantity']=1.5;
        $this->post('/admin/invoices/create.php',$data)->assertSessionHasErrors('items.0.quantity');
        $data=$this->payload();$data['items'][0]['id']=100;
        $this->post('/admin/invoices/create.php',$data)->assertSessionHasErrors('items.0');
        $this->assertDatabaseCount('invoices',0);
    }

    public function test_partial_then_full_payment_updates_balance_and_prevents_overpayment(): void
    {
        $this->post('/admin/invoices/create.php',$this->payload());
        $payment=['invoice_id'=>1,'currency'=>'USD','payment_date'=>now()->toDateString(),'payment_method'=>'cash','reference'=>'RCPT-001'];
        $this->post('/admin/invoices/payment',[...$payment,'amount'=>'4.00'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoices',['id'=>1,'status'=>'partial']);
        $this->post('/admin/invoices/payment',[...$payment,'amount'=>'6.46'])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('invoice_payments',1);
        $this->post('/admin/invoices/payment',[...$payment,'amount'=>'6.45'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoices',['id'=>1,'status'=>'paid']);
        $this->get('/admin/invoices/preview.php?id=1')->assertInertia(fn(Assert $page)=>$page->where('invoice.balance','0.00')->has('invoice.payments',2));
        $this->post('/admin/invoices/state',['invoice_id'=>1,'action'=>'cancel'])->assertSessionHasErrors('action');
        $this->assertDatabaseCount('invoice_payments',2);
    }

    public function test_payment_currency_must_match_and_drafts_must_be_issued(): void
    {
        $this->post('/admin/invoices/create.php',[...$this->payload(),'status'=>'draft']);
        $payment=['invoice_id'=>1,'amount'=>'1.00','currency'=>'USD','payment_date'=>now()->toDateString(),'payment_method'=>'cash'];
        $this->post('/admin/invoices/payment',$payment)->assertSessionHasErrors('amount');
        $this->post('/admin/invoices/state',['invoice_id'=>1,'action'=>'issue'])->assertSessionHasNoErrors();
        $this->post('/admin/invoices/payment',[...$payment,'currency'=>'IQD'])->assertSessionHasErrors('currency');
        $this->assertDatabaseCount('invoice_payments',0);
    }

    public function test_legacy_partial_balance_is_unknown_and_cannot_be_overwritten(): void
    {
        $this->post('/admin/invoices/create.php',$this->payload());
        DB::table('invoices')->where('id',1)->update(['status'=>'partial']);
        $invoice=(new InvoiceData())->decorate((new InvoiceData())->query()->first());
        $this->assertNull($invoice['balance']);$this->assertNull($invoice['paid_amount']);
        $this->post('/admin/invoices/payment',['invoice_id'=>1,'amount'=>'1','currency'=>'USD','payment_date'=>now()->toDateString(),'payment_method'=>'cash'])->assertSessionHasErrors('amount');
    }

    public function test_accounting_separates_currencies_and_does_not_count_invoices_as_booking_revenue(): void
    {
        $today=now()->toDateString();$month=now()->format('Y-m');
        DB::table('tickets')->insert([['sale_price'=>'100','cost_price'=>'60','currency'=>'USD','date'=>$today],['sale_price'=>'100000','cost_price'=>'60000','currency'=>'IQD','date'=>$today]]);
        DB::table('hotels')->insert(['sale_price'=>'50','cost_price'=>'30','currency'=>'USD','created_at'=>$today.' 12:00:00']);
        DB::table('expenses')->insert(['amount'=>'10','currency'=>'USD','date'=>$today,'description'=>'Office']);
        DB::table('payments')->insert(['amount'=>'80','currency'=>'USD','payment_date'=>$today]);
        DB::table('supplier_payments')->insert(['amount'=>'20','currency'=>'USD','payment_date'=>$today]);
        $this->post('/admin/invoices/create.php',$this->payload());
        $usd=(new AccountingReport())->build($month,'USD');$iqd=(new AccountingReport())->build($month,'IQD');
        $this->assertEquals(150,$usd['metrics']['sales']);$this->assertEquals(90,$usd['metrics']['cost']);$this->assertEquals(50,$usd['metrics']['profit']);
        $this->assertEquals(50,$usd['metrics']['cash_movement']);$this->assertEquals(100000,$iqd['metrics']['sales']);
        $this->assertEquals(150,array_sum(array_column($usd['series'],'amount')));
        $this->get('/admin/accounting')->assertOk()->assertInertia(fn(Assert $page)=>$page->component('Admin/Accounting'));
        $this->get('/admin/accounting/export?month='.$month.'&currency=USD')->assertDownload('London-Gate-'.$month.'-USD.csv');
    }

    public function test_design_preview_is_hidden_outside_local_environment(): void
    {
        $this->get('/studio/accounting')->assertNotFound();
        $this->get('/studio/invoices')->assertNotFound();
    }

    public function test_invoice_routes_require_authentication(): void
    {
        auth()->logout();
        foreach(['/admin/accounting','/admin/invoices/list.php','/admin/invoices/create.php','/admin/invoices/preview.php?id=1'] as $path)$this->get($path)->assertRedirect('/admin/login.php');
    }

    public function test_booking_receipt_rejects_currency_mismatch_and_overpayment(): void
    {
        Schema::table('tickets',function(Blueprint $table){$table->string('passenger_name')->nullable();$table->integer('customer_id')->nullable();$table->integer('supplier_id')->nullable();$table->decimal('amount_received',12,2)->default(0);$table->string('payment_status')->default('unpaid');});
        Schema::table('payments',function(Blueprint $table){$table->string('service_type')->nullable();$table->integer('service_id')->nullable();$table->integer('customer_id')->nullable();$table->string('payment_method')->nullable();});
        DB::table('tickets')->insert(['id'=>1,'sale_price'=>100,'cost_price'=>60,'currency'=>'USD','passenger_name'=>'Test traveller','date'=>now()->toDateString()]);
        $payment=['service_type'=>'ticket','service_id'=>1,'amount'=>'100','currency'=>'USD','date'=>now()->toDateString(),'payment_method'=>'cash'];
        $this->post('/admin/payments/receive.php',[...$payment,'currency'=>'IQD'])->assertSessionHasErrors('currency');
        $this->post('/admin/payments/receive.php',[...$payment,'amount'=>'100.01'])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('payments',0);
        $this->post('/admin/payments/receive.php',$payment)->assertRedirect('/admin/payments/list.php')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tickets',['id'=>1,'payment_status'=>'paid','amount_received'=>100]);
        $this->assertDatabaseHas('payments',['service_type'=>'ticket','service_id'=>1,'amount'=>100,'currency'=>'USD']);
        $this->postJson('/api/payment_update.php',['service_type'=>'ticket','service_id'=>1,'status'=>'unpaid'])->assertStatus(422);
        $this->postJson('/api/payment_update.php',['service_type'=>'ticket','service_id'=>1,'status'=>'paid'])->assertOk()->assertJsonPath('success',true);
    }

    public function test_expense_requires_positive_amount_and_appears_in_its_currency(): void
    {
        Schema::table('expenses',function(Blueprint $table){$table->string('category')->nullable();$table->text('notes')->nullable();});
        $data=['amount'=>'1500.50','currency'=>'IQD','date'=>now()->toDateString(),'category'=>'office','description'=>'Office supplies'];
        $this->post('/admin/expenses/create.php',[...$data,'amount'=>'-1'])->assertSessionHasErrors('amount');
        $this->post('/admin/expenses/create.php',$data)->assertRedirect('/admin/expenses/list.php')->assertSessionHasNoErrors();
        $this->get('/admin/expenses/list.php?currency=IQD')->assertOk()->assertInertia(fn(Assert $page)=>$page->component('Admin/Finance/Transactions')->where('summary.IQD.out',1500.5)->where('summary.USD.out',0));
    }

    public function test_supplier_payment_is_capped_at_cost_and_retains_method(): void
    {
        Schema::table('tickets',function(Blueprint $table){$table->integer('supplier_id')->nullable();});
        Schema::table('supplier_payments',function(Blueprint $table){$table->integer('supplier_id')->nullable();$table->string('service_type')->nullable();$table->integer('service_id')->nullable();});
        (require database_path('migrations/2026_10_11_000003_add_supplier_payment_method.php'))->up();
        DB::table('tickets')->insert(['id'=>1,'sale_price'=>100,'cost_price'=>60,'currency'=>'USD','supplier_id'=>1]);
        $payment=['service_type'=>'ticket','service_id'=>1,'amount'=>'60','currency'=>'USD','date'=>now()->toDateString(),'payment_method'=>'bank'];
        $this->post('/admin/payments/pay_supplier.php',[...$payment,'amount'=>'60.01'])->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('supplier_payments',0);
        $this->post('/admin/payments/pay_supplier.php',$payment)->assertSessionHasNoErrors()->assertRedirect('/admin/payments/list.php');
        $this->assertDatabaseHas('supplier_payments',['supplier_id'=>1,'amount'=>60,'payment_method'=>'bank']);
    }
}
