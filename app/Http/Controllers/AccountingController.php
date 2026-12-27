<?php
namespace App\Http\Controllers;

use App\Services\AccountingReport;
use App\Http\Requests\LegacyAccountingReportRequest;
use Inertia\Inertia;

class AccountingController extends Controller
{
    public function index(LegacyAccountingReportRequest $request, AccountingReport $report)
    {
        $filters = $request->validated();
        return Inertia::render('Admin/Accounting',['report'=>$report->build($filters['month'] ?? now()->format('Y-m'),$filters['currency'] ?? 'USD'),'preview'=>false]);
    }

    public function export(LegacyAccountingReportRequest $request, AccountingReport $report)
    {
        $filters = $request->validated();
        $data = $report->build($filters['month'],$filters['currency']);
        return response()->streamDownload(function () use ($data) {
            $file = fopen('php://output','w');
            fputcsv($file,['Period','Currency','Metric','Amount']);
            foreach ($data['metrics'] as $metric=>$amount) fputcsv($file,[$data['month'],$data['currency'],$metric,$amount]);
            fclose($file);
        },'London-Gate-'.$data['month'].'-'.$data['currency'].'.csv',['Content-Type'=>'text/csv']);
    }
}
