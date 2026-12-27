<?php

use App\Http\Controllers\BusinessAccountingController as Books;
use App\Http\Controllers\VisaCatalogueController;
use App\Http\Controllers\VisaInquiryController;
use App\Http\Controllers\HomepageBannerController;
use App\Http\Controllers\WebsiteContentController;
use App\Http\Controllers\TravelChecklistController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->get('/admin/visa_admin.php', [VisaCatalogueController::class, 'index']);
Route::middleware('auth')->post('/admin/visa_admin.php', [VisaCatalogueController::class, 'save']);

Route::middleware('auth')->prefix('/admin/books')->group(function () {
    Route::resource('visa-inquiries', VisaInquiryController::class)
        ->only(['index', 'update'])
        ->parameters(['visa-inquiries' => 'id'])
        ->where(['id' => '[0-9]+'])
        ->names('books.visa-inquiries');
    Route::post('/visa-inquiries/{id}', [VisaInquiryController::class, 'update'])->whereNumber('id');
    Route::get('/website', [WebsiteContentController::class, 'index']);
    Route::post('/website', [WebsiteContentController::class, 'save']);
    Route::resource('banners', HomepageBannerController::class)
        ->only(['index', 'store', 'update', 'destroy'])
        ->names('books.banners');
    Route::get('/travel-checklist', [TravelChecklistController::class, 'create'])->name('books.travel-checklist.create');
    Route::post('/travel-checklist', [TravelChecklistController::class, 'store'])
        ->middleware('throttle:5,1')->name('books.travel-checklist.store');
    Route::post('/banners/{banner}/move', [HomepageBannerController::class, 'move'])->whereNumber('banner');
    Route::post('/banners/{banner}', [HomepageBannerController::class, 'update'])->whereNumber('banner');
    Route::get('/', [Books::class, 'dashboard']);
    Route::get('/documents', [Books::class, 'documents']);
    Route::get('/documents/create', [Books::class, 'createDocument'])->name('books.documents.create');
    Route::post('/documents', [Books::class, 'saveDocument']);
    Route::get('/documents/{id}', [Books::class, 'showDocument'])->whereNumber('id');
    Route::post('/documents/{id}/action', [Books::class, 'documentAction'])->whereNumber('id');
    Route::post('/documents/{id}/attachments', [Books::class, 'upload'])->whereNumber('id');
    Route::get('/documents/{id}/print', [Books::class, 'printDocument'])->whereNumber('id')->name('books.documents.print');
    Route::get('/documents/{id}/logo', [Books::class, 'logo'])->whereNumber('id');
    Route::get('/attachments/{id}', [Books::class, 'download'])->whereNumber('id');
    Route::get('/parties', [Books::class, 'parties'])->name('books.parties.index');
    Route::post('/parties', [Books::class, 'saveParty']);
    Route::get('/parties/{id}', [Books::class, 'party'])->whereNumber('id');
    Route::post('/parties/{id}/opening', [Books::class, 'opening'])->whereNumber('id');
    Route::get('/parties/{id}/statement', [Books::class, 'printStatement'])->whereNumber('id');
    Route::get('/payments', [Books::class, 'payments']);
    Route::get('/payments/create', [Books::class, 'createPayment'])->name('books.payments.create');
    Route::post('/payments', [Books::class, 'savePayment']);
    Route::post('/payments/{id}/reverse', [Books::class, 'reversePayment'])->whereNumber('id');
    Route::get('/reports', [Books::class, 'reports']);
    Route::get('/reports/export', [Books::class, 'exportReports']);
    Route::get('/aging', [Books::class, 'aging'])->name('books.aging');
    Route::get('/journals', [Books::class, 'journals'])->name('books.journals.index');
    Route::post('/journals', [Books::class, 'saveJournal']);
    Route::post('/journals/{id}/reverse', [Books::class, 'reverseJournal'])->whereNumber('id');
    Route::post('/periods', [Books::class, 'closePeriod']);
    Route::get('/items', [Books::class, 'items']);
    Route::post('/items', [Books::class, 'saveItem']);
    Route::post('/stock', [Books::class, 'stock']);
    Route::get('/settings', [Books::class, 'settings']);
    Route::post('/settings', [Books::class, 'saveSettings']);
    Route::post('/users', [Books::class, 'saveUser']);
    Route::post('/accounts', [Books::class, 'saveAccount']);
    Route::post('/locale',[Books::class, 'locale']);
    Route::get('/logo',[Books::class, 'logo']);
});
