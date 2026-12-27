<?php
namespace App\Http\Controllers;
use App\Http\Requests\FilterFinanceEntriesRequest;
use App\Http\Requests\FilterLegacyInvoicesRequest;
use App\Http\Requests\LegacyAccountingReportRequest;
use App\Services\DesignPreview;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DesignPreviewController extends Controller
{
    private function guard(): void { abort_unless(app()->environment('local'),404); }
    public function accounting(LegacyAccountingReportRequest $request,DesignPreview $data)
    {
        $filters=$request->validated();
        return Inertia::render('Admin/Accounting',['report'=>$data->report($filters['month']??now()->format('Y-m'),$filters['currency']??'USD'),'preview'=>true]);
    }
    public function index(FilterLegacyInvoicesRequest $request,DesignPreview $data)
    {
        $filters=$request->validated();
        $all=$data->invoices();$rows=array_values(array_filter($all,fn($row)=>
            (!isset($filters['search'])||str_contains(strtolower($row['customer_name'].' '.$row['invoice_number']),strtolower($filters['search'])))&&
            (!isset($filters['currency'])||$row['currency']===$filters['currency'])&&
            (!isset($filters['status'])||($filters['status']==='overdue'?$row['overdue']:$row['status']===$filters['status']))));
        return Inertia::render('Admin/Invoices/Index',['invoices'=>['data'=>$rows,'from'=>count($rows)?1:0,'to'=>count($rows),'total'=>count($rows),'links'=>[]],'filters'=>$filters,
            'summary'=>array_map(fn($row)=>['currency'=>$row['currency'],'status'=>$row['status'],'count'=>1,'total'=>$row['total']],$all),'preview'=>true]);
    }
    public function create(Request $request,DesignPreview $data)
    {
        $this->guard();$source=null;
        if($request->filled('source'))foreach($data->invoices() as $invoice)if($invoice['id']===(int)$request->query('source'))$source=$invoice;
        return Inertia::render('Admin/Invoices/Create',['customers'=>$data->customers(),'source'=>$source,'today'=>now()->toDateString(),'preview'=>true]);
    }
    public function show(int $id,DesignPreview $data)
    {
        $this->guard();foreach($data->invoices() as $invoice)if($invoice['id']===$id)return Inertia::render('Admin/Invoices/Show',['invoice'=>$invoice,'preview'=>true,'printMode'=>false,'paymentsReady'=>true,'today'=>now()->toDateString()]);
        abort(404);
    }
    public function finance(FilterFinanceEntriesRequest $request,DesignPreview $data)
    {
        $kind=$request->route('kind');
        $filters=$request->validated();
        $report=$data->report(now()->format('Y-m'),'USD');
        $rows=array_map(fn($row)=>[...$row,'currency'=>'USD','method'=>'cash','category'=>$row['direction']==='out'?'office':null],$report['transactions']);
        if($kind==='expense')$rows=array_values(array_filter($rows,fn($row)=>$row['label']==='Operating expense'));
        $rows=array_values(array_filter($rows,fn($row)=>
            (!isset($filters['currency'])||$row['currency']===$filters['currency']) &&
            (!isset($filters['month'])||str_starts_with($row['date'],$filters['month'])) &&
            (!isset($filters['search'])||str_contains(strtolower($row['description'].' '.$row['label']),strtolower($filters['search'])))));
        $summary=[];foreach(['USD','IQD'] as $currency)foreach(['in','out'] as $direction)$summary[$currency][$direction]=array_sum(array_map(fn($row)=>$row['currency']===$currency&&$row['direction']===$direction?$row['amount']:0,$rows));
        return Inertia::render('Admin/Finance/Transactions',['kind'=>$kind,'rows'=>['data'=>$rows,'from'=>1,'to'=>count($rows),'total'=>count($rows),'links'=>[]],
            'filters'=>$filters,'summary'=>$summary,'preview'=>true]);
    }
    public function entry(Request $request)
    {
        $this->guard();
        return Inertia::render('Admin/Finance/Entry',['kind'=>$request->route('kind'),'today'=>now()->toDateString(),'selected'=>'','preview'=>true,
            'bookings'=>[['key'=>'ticket:128','type'=>'ticket','id'=>128,'name'=>'Dilan Ahmed · Erbil–Istanbul','currency'=>'USD','sale_price'=>840,'cost_price'=>620,'supplier_id'=>1],['key'=>'hotel:45','type'=>'hotel','id'=>45,'name'=>'Sara Hassan · City hotel','currency'=>'USD','sale_price'=>285,'cost_price'=>210,'supplier_id'=>2]]]);
    }
}
