<?php
namespace App\Services;

class DesignPreview
{
    public function customers(): array
    {
        return [ ['id'=>1,'name'=>'Ava Travel Group','email'=>'billing@example.com','phone'=>'0750 000 0000','address'=>'Erbil, Kurdistan Region'],['id'=>2,'name'=>'Dilan Ahmed','email'=>'dilan@example.com','phone'=>'0750 000 0001','address'=>'Sulaymaniyah'],['id'=>3,'name'=>'Roj Company','email'=>'travel@example.com','phone'=>'0750 000 0002','address'=>'Erbil'],['id'=>4,'name'=>'Sara Hassan','email'=>'sara@example.com','phone'=>'0750 000 0003','address'=>'Duhok'] ];
    }

    public function invoices(): array
    {
        $today = now()->toDateString();
        $rows = [ [1,0,'partial',1100,500,-4], [2,1,'unpaid',875,0,8], [3,2,'paid',2450,2450,-2], [4,3,'unpaid',1450,0,15], [5,0,'draft',360,0,30] ];
        return array_map(function($row) use ($today) {
            [$id,$customerIndex,$status,$total,$paid,$due] = $row; $customer=$this->customers()[$customerIndex];
            return [...$customer,'id'=>$id,'customer_id'=>$customer['id'],'customer_name'=>$customer['name'],'invoice_number'=>'LG-'.now()->year.'-'.str_pad((string)(128+$id),6,'0',STR_PAD_LEFT),
                'invoice_date'=>now()->subDays(10-$id)->toDateString(),'due_date'=>now()->addDays($due)->toDateString(),'currency'=>'USD','status'=>$status,
                'subtotal'=>$total+25,'discount'=>25,'total'=>$total,'paid_amount'=>$paid,'balance'=>$total-$paid,'overdue'=>$due<0&&$status!=='paid','legacy_payment_history'=>false,
                'notes'=>'Thank you for travelling with London Gate. Please include the invoice number with your payment.',
                'items'=>[['id'=>1,'description'=>'Travel services · Flight and accommodation arrangements','quantity'=>1,'unit_price'=>$total+25,'total'=>$total+25]],
                'payments'=>$paid?[['id'=>1,'amount'=>$paid,'currency'=>'USD','payment_date'=>$today,'payment_method'=>'bank_transfer','reference'=>'SAMPLE-RECEIPT']]:[],
            ];
        },$rows);
    }

    public function report(string $month,string $currency): array
    {
        $factor=$currency==='IQD'?1450:1; $daily=[]; $total=28640*$factor; $days=(int)date('t',strtotime($month.'-01'));
        $weights=[]; for($i=1;$i<=$days;$i++)$weights[]=(($i*17)%37)+5;
        $remaining=$total;
        foreach($weights as $index=>$weight) { $amount=$index===$days-1?$remaining:round($total*$weight/array_sum($weights),2);$remaining-=$amount;$daily[]=['day'=>$index+1,'amount'=>$amount]; }
        $open=array_values(array_filter($this->invoices(),fn($invoice)=>in_array($invoice['status'],['partial','unpaid'])));
        foreach($open as &$invoice){$invoice['currency']=$currency;foreach(['total','subtotal','discount','paid_amount','balance'] as $key)$invoice[$key]*=$factor;}unset($invoice);
        return ['month'=>$month,'currency'=>$currency,'counts'=>['bookings'=>84,'customers'=>36],
            'metrics'=>['sales'=>$total,'cost'=>19830*$factor,'expenses'=>1800*$factor,'profit'=>7010*$factor,'received'=>22510*$factor,'supplier_paid'=>15300*$factor,'cash_movement'=>5410*$factor,'outstanding'=>array_sum(array_column($open,'balance')),'overdue_count'=>1],
            'series'=>$daily,'breakdown'=>[['label'=>'Flights','amount'=>18720*$factor,'count'=>42],['label'=>'Visas','amount'=>6240*$factor,'count'=>28],['label'=>'Hotels','amount'=>3220*$factor,'count'=>10],['label'=>'Transfers','amount'=>460*$factor,'count'=>4]],'openInvoices'=>$open,
            'transactions'=>[['id'=>1,'label'=>'Invoice payment','description'=>'Ava Travel Group · LG invoice','date'=>$month.'-10','amount'=>500*$factor,'direction'=>'in'],['id'=>2,'label'=>'Booking payment','description'=>'Flight booking · Erbil–Istanbul','date'=>$month.'-09','amount'=>840*$factor,'direction'=>'in'],['id'=>3,'label'=>'Supplier payment','description'=>'Hotel accommodation','date'=>$month.'-08','amount'=>325*$factor,'direction'=>'out'],['id'=>4,'label'=>'Operating expense','description'=>'Office & utilities','date'=>$month.'-07','amount'=>180*$factor,'direction'=>'out']],
        ];
    }
}
