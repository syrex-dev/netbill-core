<?php

use App\Http\Controllers\BillingDocumentController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\DataTransferController;
use App\Http\Controllers\DevQuickLoginController;
use App\Http\Controllers\FieldPwaController;
use App\Http\Controllers\HotspotBatchPrintController;
use App\Http\Controllers\PublicInvoiceController;
use App\Http\Controllers\PublicRegistrationController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\RouterBackupController;
use App\Http\Controllers\TicketAttachmentController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Quick login khusus pengembangan lokal (403 otomatis di luar APP_ENV=local)
Route::post('/dev/quick-login', DevQuickLoginController::class)
    ->middleware('throttle:30,1')
    ->name('dev.quick-login');

// Halaman publik tagihan lewat token acak (tanpa login, rate limited)
Route::get('/tagihan/{token}', [PublicInvoiceController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('public.invoice.show');

Route::get('/tagihan/{token}/pdf', [PublicInvoiceController::class, 'downloadPdf'])
    ->middleware('throttle:30,1')
    ->name('public.invoice.pdf');

// Pendaftaran calon pelanggan online (tanpa login, rate limited)
Route::get('/daftar', [PublicRegistrationController::class, 'show'])->name('public.register');
Route::post('/daftar', [PublicRegistrationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('public.register.store');

// Mode HP / PWA untuk Teknisi & Kolektor
Route::get('/lapangan', FieldPwaController::class)
    ->middleware('auth')
    ->name('field.pwa');

Route::post('/lapangan/register', [FieldPwaController::class, 'registerLead'])
    ->middleware(['auth', 'throttle:20,1'])
    ->name('field.pwa.register');

Route::post('/lapangan/payments', [FieldPwaController::class, 'recordCashPayment'])
    ->middleware(['auth', 'throttle:30,1'])
    ->name('field.pwa.payments');

Route::post('/lapangan/deposits', [FieldPwaController::class, 'submitDeposit'])
    ->middleware(['auth', 'throttle:20,1'])
    ->name('field.pwa.deposits');

Route::post('/lapangan/logout', [FieldPwaController::class, 'logout'])
    ->middleware('auth')
    ->name('field.pwa.logout');

Route::get('/lapangan/qris', [FieldPwaController::class, 'qrisImage'])
    ->middleware('auth')
    ->name('field.pwa.qris');

// Portal Pelanggan (login OTP WhatsApp, tanpa payment gateway)
Route::prefix('portal')->name('portal.')->group(function (): void {
    Route::get('/login', [CustomerPortalController::class, 'showLogin'])->name('login');
    Route::post('/login/request-otp', [CustomerPortalController::class, 'requestOtp'])
        ->middleware('throttle:10,1')
        ->name('request-otp');
    Route::post('/login/verify-otp', [CustomerPortalController::class, 'verifyOtp'])
        ->middleware('throttle:15,1')
        ->name('verify-otp');
    Route::post('/logout', [CustomerPortalController::class, 'logout'])->name('logout');

    Route::get('/', [CustomerPortalController::class, 'dashboard'])->name('dashboard');
    Route::post('/switch-account', [CustomerPortalController::class, 'switchAccount'])
        ->middleware('throttle:20,1')
        ->name('switch-account');
    Route::post('/confirm-transfer', [CustomerPortalController::class, 'confirmTransfer'])
        ->middleware('throttle:10,1')
        ->name('confirm-transfer');
    Route::post('/report-issue', [CustomerPortalController::class, 'reportIssue'])
        ->middleware('throttle:10,1')
        ->name('report-issue');
    Route::post('/request-package', [CustomerPortalController::class, 'requestPackageChange'])
        ->middleware('throttle:10,1')
        ->name('request-package');
});

Route::middleware(['auth'])->prefix('admin/downloads')->name('admin.downloads.')->group(function (): void {
    Route::get('/customer-template/{format}', [DataTransferController::class, 'downloadCustomerTemplate'])
        ->name('customer-template');

    Route::get('/import-errors/{importBatch}', [DataTransferController::class, 'downloadImportErrors'])
        ->name('import-errors');

    Route::get('/export-customers', [DataTransferController::class, 'exportCustomers'])
        ->name('export-customers');

    Route::get('/export-invoices', [DataTransferController::class, 'exportInvoices'])
        ->name('export-invoices');

    Route::get('/export-payments', [DataTransferController::class, 'exportPayments'])
        ->name('export-payments');

    Route::get('/receipt/{payment}', [BillingDocumentController::class, 'downloadReceipt'])
        ->name('receipt');

    Route::get('/payment-proof/{payment}', [BillingDocumentController::class, 'downloadProof'])
        ->name('payment-proof');

    Route::get('/collector-deposit-proof/{collectorDeposit}', [BillingDocumentController::class, 'downloadCollectorDepositProof'])
        ->name('collector-deposit-proof');

    Route::get('/ticket-attachment/{attachment}', TicketAttachmentController::class)
        ->name('ticket-attachment');

    Route::get('/router-backup/{backup}', [RouterBackupController::class, 'download'])
        ->name('router-backup');

    Route::get('/payment-confirmation-proof/{confirmation}', [CustomerPortalController::class, 'downloadProof'])
        ->name('payment-confirmation-proof');

    Route::get('/hotspot-batch/{batch}/print', HotspotBatchPrintController::class)
        ->name('hotspot-batch.print');

    // Ekspor laporan (Excel & PDF)
    Route::get('/reports/profit-loss/{format}', [ReportExportController::class, 'profitLoss'])
        ->whereIn('format', ['xlsx', 'pdf'])
        ->name('reports.profit-loss');

    Route::get('/reports/arrears/{format}', [ReportExportController::class, 'arrears'])
        ->whereIn('format', ['xlsx', 'pdf'])
        ->name('reports.arrears');

    Route::get('/reports/revenue/{format}', [ReportExportController::class, 'revenue'])
        ->whereIn('format', ['xlsx', 'pdf'])
        ->name('reports.revenue');

    Route::get('/reports/collector-deposits/{format}', [ReportExportController::class, 'collectorDeposits'])
        ->whereIn('format', ['xlsx', 'pdf'])
        ->name('reports.collector-deposits');
});
