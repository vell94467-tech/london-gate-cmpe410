<?php
namespace App\Http\Controllers;

use App\Services\InvoiceAmounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class FinanceEntryController extends Controller
{
    private const SERVICES=['ticket'=>['tickets','passenger_name'],'visa'=>['visas','applicant_name'],'hotel'=>['hotels','guest_name']];

    public function create(Request $request)
    {
        $kind=$request->route('kind');$bookings=[];
        if($kind!=='expense')foreach(self::SERVICES as $type=>[$table,$name]) {
            $query=DB::table($table)->select('id',$name,'sale_price','cost_price','currency','supplier_id')->orderByDesc('id')->limit(300);
            if($kind==='supplier')$query->whereNotNull('supplier_id');
            foreach($query->get() as $row)$bookings[]=['key'=>$type.':'.$row->id,'type'=>$type,'id'=>$row->id,'name'=>$row->{$name},'currency'=>$row->currency,'sale_price'=>$row->sale_price,'cost_price'=>$row->cost_price,'supplier_id'=>$row->supplier_id];
        }
        return Inertia::render('Admin/Finance/Entry',['kind'=>$kind,'bookings'=>$bookings,'today'=>now()->toDateString(),'selected'=>$request->query('type','').':'.$request->query('id',''),'preview'=>false]);
    }

    public function store(Request $request)
    {
        $kind=$request->route('kind');
        $common=['amount'=>'required|decimal:0,2|gt:0|max:9999999999.99','currency'=>['required',Rule::in(['USD','IQD'])],'date'=>'required|date_format:Y-m-d|before_or_equal:today','notes'=>'nullable|string|max:5000'];
        if($kind==='expense') {
            $data=$request->validate([...$common,'category'=>['required',Rule::in(['rent','salary','marketing','office','utilities','other'])],'description'=>'required|string|max:255']);
            DB::table('expenses')->insert([...$data,'amount'=>InvoiceAmounts::decimal(InvoiceAmounts::cents($data['amount']))]);
            return redirect('/admin/expenses/list.php')->with('success','Expense recorded.');
        }
        $data=$request->validate([...$common,'service_type'=>['required',Rule::in(array_keys(self::SERVICES))],'service_id'=>'required|integer|min:1','payment_method'=>['required',Rule::in(['cash','bank','transfer','other'])]]);
        DB::transaction(function()use($data,$kind){
            [$table]=self::SERVICES[$data['service_type']];
            $service=DB::table($table)->where('id',$data['service_id'])->lockForUpdate()->first();
            if(!$service)throw ValidationException::withMessages(['service_id'=>'Choose an existing booking.']);
            if($service->currency!==$data['currency'])throw ValidationException::withMessages(['currency'=>'Payment currency must match the booking.']);
            $ledger=$kind==='supplier'?'supplier_payments':'payments';
            $prior=DB::table($ledger)->where('service_type',$data['service_type'])->where('service_id',$service->id)->get();
            if($prior->contains(fn($row)=>$row->currency!==$service->currency))throw ValidationException::withMessages(['amount'=>'This booking has payments in another currency. Reconcile those records before recording a new payment.']);
            $paid=$prior->sum(fn($row)=>InvoiceAmounts::cents($row->amount));
            if($kind==='receipt') {
                if(($service->payment_status??'unpaid')==='paid')throw ValidationException::withMessages(['amount'=>'This booking is already marked paid.']);
                $stored=isset($service->amount_received)?InvoiceAmounts::cents($service->amount_received):$paid;
                if($stored!==$paid || (($service->payment_status??'')==='partial' && !$paid))throw ValidationException::withMessages(['amount'=>'Earlier payments do not match the recorded payment history. Reconcile this booking before receiving another payment.']);
            } else if(empty($service->supplier_id))throw ValidationException::withMessages(['service_id'=>'Assign a supplier to this booking first.']);
            $total=InvoiceAmounts::cents($kind==='supplier'?$service->cost_price:$service->sale_price);$amount=InvoiceAmounts::cents($data['amount']);
            if($amount>$total-$paid)throw ValidationException::withMessages(['amount'=>'Payment exceeds the remaining booking balance.']);
            $record=['service_type'=>$data['service_type'],'service_id'=>$service->id,'amount'=>InvoiceAmounts::decimal($amount),'currency'=>$data['currency'],'payment_date'=>$data['date'],'notes'=>$data['notes']??null];
            if($kind==='supplier') {
                $record['supplier_id']=$service->supplier_id;
                if(Schema::hasColumn('supplier_payments','payment_method'))$record['payment_method']=$data['payment_method'];
            } else {
                $record['payment_method']=$data['payment_method'];$record['customer_id']=$service->customer_id??null;
            }
            DB::table($ledger)->insert($record);
            if($kind==='receipt') {
                $update=['payment_status'=>$paid+$amount===$total?'paid':'partial'];
                if(Schema::hasColumn($table,'amount_received'))$update['amount_received']=InvoiceAmounts::decimal($paid+$amount);
                DB::table($table)->where('id',$service->id)->update($update);
            }
        });
        return redirect('/admin/payments/list.php')->with('success',$kind==='supplier'?'Supplier payment recorded.':'Booking payment recorded.');
    }

    public function index(Request $request)
    {
        $kind=$request->route('kind');$filters=$request->validate(['currency'=>['nullable',Rule::in(['USD','IQD'])],'month'=>'nullable|date_format:Y-m','search'=>'nullable|string|max:100']);
        $rows=[];
        foreach($kind==='expense'?['expenses'=>['Expense','out','date']]:['payments'=>['Booking payment','in','payment_date'],'supplier_payments'=>['Supplier payment','out','payment_date'],'invoice_payments'=>['Invoice payment','in','payment_date']] as $table=>[$label,$direction,$date]) {
            if($table==='invoice_payments' && !Schema::hasTable($table))continue;
            $query=DB::table($table);
            if($currency=$filters['currency']??null)$query->where('currency',$currency);
            if($month=$filters['month']??null)$query->whereDate($date,'>=',$month.'-01')->whereDate($date,'<=',date('Y-m-t',strtotime($month.'-01')));
            foreach($query->orderByDesc($date)->get() as $row) {
                $description=$row->description??$row->reference??$row->notes??($label.' #'.$row->id);
                if(($filters['search']??'')!=='' && !str_contains(mb_strtolower($description.' '.$label),mb_strtolower($filters['search'])))continue;
                $rows[]=['id'=>$table.'-'.$row->id,'label'=>$label,'description'=>$description,'date'=>$row->{$date},'amount'=>$row->amount,'currency'=>$row->currency,'direction'=>$direction,'method'=>$row->payment_method??'Not recorded','category'=>$row->category??null];
            }
        }
        usort($rows,fn($a,$b)=>strcmp($b['date']??'',$a['date']??''));
        $page=max(1,(int)$request->query('page',1));$paginator=new \Illuminate\Pagination\LengthAwarePaginator(array_slice($rows,($page-1)*20,20),count($rows),20,$page,['path'=>$request->url(),'query'=>$request->query()]);
        $summary=[];foreach(['USD','IQD'] as $currency)foreach(['in','out'] as $direction)$summary[$currency][$direction]=array_sum(array_map(fn($row)=>$row['currency']===$currency&&$row['direction']===$direction?InvoiceAmounts::cents($row['amount']):0,$rows))/100;
        return Inertia::render('Admin/Finance/Transactions',['kind'=>$kind,'rows'=>$paginator,'filters'=>$filters,'summary'=>$summary,'preview'=>false]);
    }

    public function bookingStatus(Request $request)
    {
        $data=$request->validate(['service_type'=>['required',Rule::in(array_keys(self::SERVICES))],'service_id'=>'required|integer|min:1','status'=>'required|in:paid,partial,unpaid']);
        return DB::transaction(function()use($data){
            [$table]=self::SERVICES[$data['service_type']];
            $service=DB::table($table)->where('id',$data['service_id'])->lockForUpdate()->first();
            if(!$service)return response()->json(['success'=>false,'error'=>'Booking not found.'],404);
            $rows=DB::table('payments')->where('service_type',$data['service_type'])->where('service_id',$service->id)->get();
            if($rows->contains(fn($row)=>$row->currency!==$service->currency))return response()->json(['success'=>false,'error'=>'Payments in different currencies need reconciliation.'],422);
            $paid=$rows->sum(fn($row)=>InvoiceAmounts::cents($row->amount));$total=InvoiceAmounts::cents($service->sale_price);
            $status=$paid>=$total?'paid':($paid>0?'partial':'unpaid');
            if($status!==$data['status'])return response()->json(['success'=>false,'error'=>'Payment status must match recorded receipts. Use Payments to record a receipt.'],422);
            DB::table($table)->where('id',$service->id)->update(['payment_status'=>$status]);
            return response()->json(['success'=>true,'message'=>'Payment status verified against recorded receipts.']);
        });
    }
}
