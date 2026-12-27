<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountingReport
{
    public function build(string $month, string $currency): array
    {
        $start = $month.'-01'; $end = date('Y-m-t',strtotime($start));
        $sales = 0; $cost = 0; $series = []; $breakdown = [];
        foreach (['tickets'=>'Flights','visas'=>'Visas','hotels'=>'Hotels','transfers'=>'Transfers'] as $table=>$label) {
            $date = $table === 'tickets' ? 'date' : 'created_at';
            $rows = DB::table($table)->where('currency',$currency)->whereDate($date,'>=',$start)->whereDate($date,'<=',$end)->get(['sale_price','cost_price',$date]);
            $amount = 0;
            foreach ($rows as $row) {
                $revenue = InvoiceAmounts::cents($row->sale_price); $expense = InvoiceAmounts::cents($row->cost_price);
                $sales += $revenue; $cost += $expense; $amount += $revenue;
                $day = (int)substr($row->{$date},8,2);
                $series[$day] = ($series[$day] ?? 0) + $revenue;
            }
            $breakdown[] = ['label'=>$label,'amount'=>$amount / 100,'count'=>$rows->count()];
        }
        $expenseRows = DB::table('expenses')->where('currency',$currency)->whereBetween('date',[$start,$end])->get(['amount','description','date']);
        $expenses = $expenseRows->sum(fn($row) => InvoiceAmounts::cents($row->amount));
        $receipts = DB::table('payments')->where('currency',$currency)->whereBetween('payment_date',[$start,$end])->get();
        $supplierPayments = DB::table('supplier_payments')->where('currency',$currency)->whereBetween('payment_date',[$start,$end])->get();
        $invoicePayments = Schema::hasTable('invoice_payments') ? DB::table('invoice_payments')->where('currency',$currency)->whereBetween('payment_date',[$start,$end])->get() : collect();
        $received = $receipts->sum(fn($row) => InvoiceAmounts::cents($row->amount)) + $invoicePayments->sum(fn($row) => InvoiceAmounts::cents($row->amount));
        $paidOut = $supplierPayments->sum(fn($row) => InvoiceAmounts::cents($row->amount));
        $invoiceData = new InvoiceData();
        $open = $invoiceData->query()->where('i.currency',$currency)->whereIn('i.status',['unpaid','partial','sent'])->orderBy('i.due_date')->get();
        $invoiceData->loadPayments($open);
        $open = $open->map(fn($invoice) => $invoiceData->decorate($invoice));
        $recent = [];
        foreach ([[$receipts,'Booking payment','in'],[$invoicePayments,'Invoice payment','in'],[$supplierPayments,'Supplier payment','out']] as [$rows,$label,$direction])
            foreach ($rows as $row) $recent[] = ['id'=>$label.'-'.$row->id,'label'=>$label,'description'=>$row->notes ?? $row->reference ?? ('Record #'.$row->id),'date'=>$row->payment_date,'amount'=>$row->amount,'direction'=>$direction];
        foreach ($expenseRows as $row) $recent[] = ['id'=>'expense-'.count($recent),'label'=>'Operating expense','description'=>$row->description,'date'=>$row->date,'amount'=>$row->amount,'direction'=>'out'];
        usort($recent,fn($a,$b) => strcmp($b['date'] ?? '',$a['date'] ?? ''));
        $days = [];
        for ($day=1;$day<=(int)date('t',strtotime($start));$day++) $days[] = ['day'=>$day,'amount'=>($series[$day] ?? 0) / 100];
        return ['currency'=>$currency,'month'=>$month,
            'metrics'=>['sales'=>$sales/100,'cost'=>$cost/100,'expenses'=>$expenses/100,'profit'=>($sales-$cost-$expenses)/100,'received'=>$received/100,'supplier_paid'=>$paidOut/100,'cash_movement'=>($received-$paidOut-$expenses)/100,
                'outstanding'=>$open->sum(fn($invoice) => $invoice['balance'] === null ? 0 : InvoiceAmounts::cents($invoice['balance']))/100,'overdue_count'=>$open->where('overdue',true)->count(),
                'unreconciled_count'=>$open->filter(fn($invoice) => $invoice['balance'] === null)->count()],
            'series'=>$days,'breakdown'=>$breakdown,'transactions'=>array_slice($recent,0,8),'openInvoices'=>$open->take(5)->values(),
            'counts'=>['customers'=>DB::table('customers')->count(),'bookings'=>array_sum(array_column($breakdown,'count'))],
        ];
    }
}
