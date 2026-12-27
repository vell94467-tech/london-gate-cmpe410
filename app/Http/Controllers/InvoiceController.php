<?php
namespace App\Http\Controllers;

use App\Services\InvoiceAmounts;
use App\Services\InvoiceData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class InvoiceController extends Controller
{
    public function index(Request $request, InvoiceData $data)
    {
        $filters = $request->validate(['search'=>'nullable|string|max:100','status'=>['nullable',Rule::in(['draft','unpaid','partial','paid','cancelled','overdue'])],'currency'=>['nullable',Rule::in(['USD','IQD'])]]);
        $query = $data->query();
        if ($search = $filters['search'] ?? null) $query->where(fn($q) => $q->where('i.invoice_number','like','%'.$search.'%')->orWhere('c.name','like','%'.$search.'%'));
        if ($currency = $filters['currency'] ?? null) $query->where('i.currency',$currency);
        if (($filters['status'] ?? null) === 'overdue') $query->whereIn('i.status',['unpaid','partial','sent'])->where('i.due_date','<',now()->toDateString());
        elseif ($status = $filters['status'] ?? null) $query->where('i.status',$status);
        $invoices = $query->orderByDesc('i.id')->paginate(15)->withQueryString();
        $data->loadPayments($invoices->getCollection());
        $invoices->through(fn($invoice) => $data->decorate($invoice));
        $summary = DB::table('invoices')->selectRaw('currency, status, COUNT(*) as count, SUM(total) as total')->groupBy('currency','status')->get();
        return Inertia::render('Admin/Invoices/Index',['invoices'=>$invoices,'filters'=>$filters,'summary'=>$summary,'preview'=>false]);
    }

    public function create(Request $request, InvoiceData $data)
    {
        $source = null;
        if ($request->filled('source')) {
            $invoice = $data->query()->where('i.id',(int)$request->input('source'))->first();
            abort_unless($invoice,404);
            $source = (array)$invoice;
            $source['items'] = DB::table('invoice_items')->where('invoice_id',$invoice->id)->get();
        }
        return Inertia::render('Admin/Invoices/Create',['customers'=>DB::table('customers')->orderBy('name')->get(['id','name','email','phone','address']), 'source'=>$source,'today'=>now()->toDateString(),'preview'=>false]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id'=>'required|integer|exists:customers,id','invoice_date'=>'required|date_format:Y-m-d',
            'due_date'=>'nullable|date_format:Y-m-d|after_or_equal:invoice_date','currency'=>['required',Rule::in(['USD','IQD'])],
            'status'=>['required',Rule::in(['draft','unpaid'])],'discount'=>'required|decimal:0,2|min:0|max:9999999999.99',
            'notes'=>'nullable|string|max:5000','items'=>'required|array|min:1|max:100',
            'items.*'=>'required|array:description,quantity,unit_price',
            'items.*.description'=>'required|string|max:255','items.*.quantity'=>'required|integer|min:1|max:1000000',
            'items.*.unit_price'=>'required|decimal:0,2|min:0|max:9999999999.99',
        ]);
        $amounts = InvoiceAmounts::calculate($data['items'],$data['discount']);
        $id = DB::transaction(function () use ($data,$amounts) {
            $id = DB::table('invoices')->insertGetId([
                'invoice_number'=>'LG-'.now()->format('ymd').'-'.strtoupper((string) Str::ulid()),
                'customer_id'=>$data['customer_id'],'invoice_date'=>$data['invoice_date'],'due_date'=>$data['due_date'] ?? null,
                'currency'=>$data['currency'],'status'=>$data['status']==='unpaid'&&$amounts['total']==='0.00'?'paid':$data['status'],'notes'=>$data['notes'] ?? null,
                'subtotal'=>$amounts['subtotal'],'discount'=>$amounts['discount'],'total'=>$amounts['total'],
            ]);
            DB::table('invoices')->where('id',$id)->update(['invoice_number'=>'LG-'.now()->year.'-'.str_pad((string)$id,6,'0',STR_PAD_LEFT)]);
            foreach ($amounts['items'] as $item) DB::table('invoice_items')->insert([...$item,'invoice_id'=>$id]);
            return $id;
        });
        return redirect('/admin/invoices/preview.php?id='.$id)->with('success','Your invoice has been created.');
    }

    public function show(Request $request, InvoiceData $data)
    {
        $invoice = $data->query()->where('i.id',(int)$request->query('id'))->first();
        abort_unless($invoice,404);
        $invoice = $data->decorate($invoice);
        $invoice['items'] = DB::table('invoice_items')->where('invoice_id',$invoice['id'])->orderBy('id')->get();
        return Inertia::render('Admin/Invoices/Show',['invoice'=>$invoice,'preview'=>false,'printMode'=>$request->routeIs('invoices.print'),'paymentsReady'=>Schema::hasTable('invoice_payments'),'today'=>now()->toDateString()]);
    }

    public function payment(Request $request)
    {
        abort_unless(Schema::hasTable('invoice_payments'),503,'Run the database migrations to enable invoice payment history.');
        $data = $request->validate(['invoice_id'=>'required|integer|exists:invoices,id','amount'=>'required|decimal:0,2|gt:0|max:9999999999.99',
            'currency'=>['required',Rule::in(['USD','IQD'])],'payment_date'=>'required|date_format:Y-m-d|before_or_equal:today',
            'payment_method'=>['required',Rule::in(['cash','bank_transfer','card','other'])],'reference'=>'nullable|string|max:150']);
        DB::transaction(function () use ($data,$request) {
            $invoice = DB::table('invoices')->where('id',$data['invoice_id'])->lockForUpdate()->first();
            if (in_array($invoice->status,['draft','cancelled','paid'])) throw ValidationException::withMessages(['amount'=>'This invoice cannot receive a payment in its current status.']);
            if ($invoice->currency !== $data['currency']) throw ValidationException::withMessages(['currency'=>'Record the payment in the invoice currency.']);
            $payments = DB::table('invoice_payments')->where('invoice_id',$invoice->id)->get();
            if ($invoice->status === 'partial' && $payments->isEmpty()) throw ValidationException::withMessages(['amount'=>'This older invoice has no payment history. Reconcile its existing payments before recording another payment.']);
            $paid = $payments->sum(fn($payment) => InvoiceAmounts::cents($payment->amount));
            $amount = InvoiceAmounts::cents($data['amount']); $total = InvoiceAmounts::cents($invoice->total);
            if ($amount > $total - $paid) throw ValidationException::withMessages(['amount'=>'Payment cannot exceed the outstanding balance.']);
            DB::table('invoice_payments')->insert([...$data,'amount'=>InvoiceAmounts::decimal($amount),'recorded_by'=>$request->user()->id]);
            DB::table('invoices')->where('id',$invoice->id)->update(['status'=>$paid + $amount === $total ? 'paid' : 'partial']);
        });
        return back()->with('success','Payment recorded. The invoice balance is updated.');
    }

    public function state(Request $request)
    {
        $data = $request->validate(['invoice_id'=>'required|integer|exists:invoices,id','action'=>['required',Rule::in(['issue','cancel'])]]);
        DB::transaction(function () use ($data,$request) {
            $invoice = DB::table('invoices')->where('id',$data['invoice_id'])->lockForUpdate()->first();
            if ($data['action'] === 'issue') {
                if ($invoice->status !== 'draft') throw ValidationException::withMessages(['action'=>'Only drafts can be issued.']);
                DB::table('invoices')->where('id',$invoice->id)->update(['status'=>InvoiceAmounts::cents($invoice->total)===0?'paid':'unpaid']);
            } else {
                abort_unless($request->user()->role === 'admin',403);
                $hasPayments = Schema::hasTable('invoice_payments') && DB::table('invoice_payments')->where('invoice_id',$invoice->id)->exists();
                if ($hasPayments || in_array($invoice->status,['paid','partial','cancelled'])) throw ValidationException::withMessages(['action'=>'Invoices with payments cannot be cancelled.']);
                DB::table('invoices')->where('id',$invoice->id)->update(['status'=>'cancelled']);
            }
        });
        return back()->with('success',$data['action'] === 'issue' ? 'Invoice issued.' : 'Invoice cancelled. Its history is preserved.');
    }
}
