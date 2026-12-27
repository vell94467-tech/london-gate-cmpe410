<?php
namespace App\Http\Controllers;

use App\Services\AccountingReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AccountingController extends Controller
{
    public function index(Request $request, AccountingReport $report)
    {
        $filters = $request->validate(['month'=>'nullable|date_format:Y-m','currency'=>['nullable',Rule::in(['USD','IQD'])]]);
        return Inertia::render('Admin/Accounting',['report'=>$report->build($filters['month'] ?? now()->format('Y-m'),$filters['currency'] ?? 'USD'),'preview'=>false]);
    }

    public function export(Request $request, AccountingReport $report)
    {
        $filters = $request->validate(['month'=>'required|date_format:Y-m','currency'=>['required',Rule::in(['USD','IQD'])]]);
        $data = $report->build($filters['month'],$filters['currency']);
        return response()->streamDownload(function () use ($data) {
            $file = fopen('php://output','w');
            fputcsv($file,['Period','Currency','Metric','Amount']);
            foreach ($data['metrics'] as $metric=>$amount) fputcsv($file,[$data['month'],$data['currency'],$metric,$amount]);
            fclose($file);
        },'London-Gate-'.$data['month'].'-'.$data['currency'].'.csv',['Content-Type'=>'text/csv']);
    }
}
