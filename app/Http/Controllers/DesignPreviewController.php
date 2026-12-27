<?php
namespace App\Http\Controllers;
use App\Services\DesignPreview;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DesignPreviewController extends Controller
{
    private function guard(): void { abort_unless(app()->environment('local'),404); }
    public function accounting(Request $request,DesignPreview $data)
    {
        $this->guard();
        $filters=$request->validate(['month'=>'nullable|date_format:Y-m','currency'=>['nullable',Rule::in(['USD','IQD'])]]);
        return Inertia::render('Admin/Accounting',['report'=>$data->report($filters['month']??now()->format('Y-m'),$filters['currency']??'USD'),'preview'=>true]);
    }
    public function index(Request $request,DesignPreview $data)
    {
        $this->guard();$filters=$request->validate(['search'=>'nullable|string|max:100','status'=>'nullable|string|max:30','currency'=>['nullable',Rule::in(['USD','IQD'])]]);
        $all=$data->invoices();$rows=array_values(array_filter($all,fn($row)=>
            (!$request->filled('search')||str_contains(strtolower($row['customer_name'].' '.$row['invoice_number']),strtolower($filters['search'])))&&
            (!$request->filled('currency')||$row['currency']===$filters['currency'])&&
            (!$request->filled('status')||($filters['status']==='overdue'?$row['overdue']:$row['status']===$filters['status']))));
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
    public function finance(Request $request,DesignPreview $data)
    {
        $this->guard();$kind=$request->route('kind');
        $filters=$request->validate(['currency'=>['nullable',Rule::in(['USD','IQD'])],'month'=>'nullable|date_format:Y-m','search'=>'nullable|string|max:100']);
        $report=$data->report(now()->format('Y-m'),'USD');
        $rows=array_map(fn($row)=>[...$row,'currency'=>'USD','method'=>'cash','category'=>$row['direction']==='out'?'office':null],$report['transactions']);
        if($kind==='expense')$rows=array_values(array_filter($rows,fn($row)=>$row['label']==='Operating expense'));
        $rows=array_values(array_filter($rows,fn($row)=>
            (!$request->filled('currency')||$row['currency']===$filters['currency']) &&
            (!$request->filled('month')||str_starts_with($row['date'],$filters['month'])) &&
            (!$request->filled('search')||str_contains(strtolower($row['description'].' '.$row['label']),strtolower($filters['search'])))));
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
