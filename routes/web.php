<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LegacyController;
use App\Http\Controllers\AccountingController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\TravelRequestController;
use App\Http\Controllers\DesignPreviewController;
use App\Http\Controllers\FinanceEntryController;
use App\Http\Controllers\HomepageBannerController;
use App\Http\Controllers\WebsiteContentController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
Route::get('/', [HomepageBannerController::class, 'home']);
Route::get('/index.php', [HomepageBannerController::class, 'home']);
Route::get('/banners/{banner}/image', [HomepageBannerController::class, 'image'])->whereNumber('banner');
Route::get('/website-media/{asset}/image', [WebsiteContentController::class, 'image'])->whereNumber('asset');
foreach (['about' => 'About', 'services' => 'Services'] as $slug => $page) {
    Route::get('/'.$slug, fn () => Inertia::render('Public/'.$page));
    Route::get('/'.$slug.'.php', fn () => Inertia::render('Public/'.$page));
}
Route::get('/admin/login.php', [AuthController::class, 'create'])->name('login');
Route::post('/admin/login.php', [AuthController::class, 'store'])->middleware('throttle:6,1');
Route::post('/admin/logout.php', [AuthController::class, 'destroy'])->name('logout');
Route::get('/admin/logout.php', [AuthController::class, 'destroy']);
Route::get('/customer/visas_data.json', function () {
    $data=app(\App\Services\VisaCatalogue::class)->read();
    $strip=function(array $row) use (&$strip) { unset($row['coPrice'],$row['cost_price'],$row['company_price']); foreach ($row as $key=>$value) if(is_array($value)) $row[$key]=$strip($value); return $row; };
    return response()->json($strip($data));
});
Route::get('/visas', [TravelRequestController::class, 'visas']);
Route::get('/visa-catalog.php', [TravelRequestController::class, 'visas']);
Route::get('/customer/visa_guide.php', [TravelRequestController::class, 'visas']);
Route::get('/customer/visa_guide.html', [TravelRequestController::class, 'visas']);
foreach (['contact'=>'contact','contact.php'=>'contact','customer/contact_form.php'=>'contact','customer/book_ticket.php'=>'flight','customer/hotel_booking.php'=>'hotel','customer/visa_services.php'=>'visa'] as $path=>$kind) {
    Route::get('/'.$path,[TravelRequestController::class,'create'])->defaults('kind',$kind);
    Route::post('/'.$path,[TravelRequestController::class,'store'])->defaults('kind',$kind)->middleware('throttle:15,1');
}
Route::middleware('auth')->group(function () {
    Route::get('/admin/dashboard.php',[AccountingController::class,'index']);
    Route::get('/admin/accounting',[AccountingController::class,'index']);
    Route::get('/admin/accounting/export',[AccountingController::class,'export']);
    foreach(['monthly','profit','charts'] as $report) Route::get('/admin/reports/'.$report.'.php',[AccountingController::class,'index']);
    Route::get('/admin/invoices/list.php',[InvoiceController::class,'index']);
    Route::get('/admin/invoices/create.php',[InvoiceController::class,'create']);
    Route::post('/admin/invoices/create.php',[InvoiceController::class,'store']);
    Route::get('/admin/invoices/preview.php',[InvoiceController::class,'show']);
    Route::get('/admin/invoices/print.php',[InvoiceController::class,'show'])->name('invoices.print');
    Route::post('/admin/invoices/payment',[InvoiceController::class,'payment']);
    Route::post('/admin/invoices/state',[InvoiceController::class,'state']);
    foreach(['admin/payments/receive.php'=>'receipt','admin/payments/pay_supplier.php'=>'supplier','admin/expenses/create.php'=>'expense'] as $path=>$kind){
        Route::get('/'.$path,[FinanceEntryController::class,'create'])->defaults('kind',$kind);
        Route::post('/'.$path,[FinanceEntryController::class,'store'])->defaults('kind',$kind);
    }
    Route::get('/admin/payments/list.php',[FinanceEntryController::class,'index'])->defaults('kind','payment');
    Route::post('/api/payment_update.php',[FinanceEntryController::class,'bookingStatus']);
    Route::get('/admin/expenses/list.php',[FinanceEntryController::class,'index'])->defaults('kind','expense');
    // Old delete URLs no longer remove invoices and their payment history.
    Route::match(['GET','POST'],'/admin/invoices/delete.php',fn () => redirect('/admin/invoices/list.php')->with('success','Open the invoice to cancel it while preserving its history.'));
});
Route::get('/studio/accounting',[DesignPreviewController::class,'accounting']);
Route::get('/studio/overview',[DesignPreviewController::class,'accounting']);
Route::get('/studio/invoices',[DesignPreviewController::class,'index']);
Route::get('/studio/invoices/create',[DesignPreviewController::class,'create']);
Route::get('/studio/invoices/{id}',[DesignPreviewController::class,'show'])->whereNumber('id');
Route::get('/studio/payments',[DesignPreviewController::class,'finance'])->defaults('kind','payment');
Route::get('/studio/expenses',[DesignPreviewController::class,'finance'])->defaults('kind','expense');
Route::get('/studio/payments/receive',[DesignPreviewController::class,'entry'])->defaults('kind','receipt');
Route::get('/studio/payments/supplier',[DesignPreviewController::class,'entry'])->defaults('kind','supplier');
Route::get('/studio/expenses/create',[DesignPreviewController::class,'entry'])->defaults('kind','expense');
require __DIR__.'/accounting.php';
// Setup and diagnostic scripts are excluded by the controller's allowlist.
Route::match(['GET','POST','PUT','PATCH','DELETE'], '/{path}', LegacyController::class)->where('path', '.*');
