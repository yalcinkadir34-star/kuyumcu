<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaborController;
use App\Http\Controllers\RamatController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Controllers\WorkshopDeliveryController;
use Illuminate\Support\Facades\Route;

// Programda şifre yok: açılınca ilk aktif kullanıcıyla otomatik giriş yapılır
Route::middleware(['auto-login', 'auth', 'active'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::post('/cariler/hizli-ekle', [AccountController::class, 'quickStore'])->name('accounts.quick-store');
    Route::resource('cariler', AccountController::class)
        ->names('accounts')
        ->parameters(['cariler' => 'account']);

    Route::resource('kasalar', CashRegisterController::class)
        ->names('cash-registers')
        ->parameters(['kasalar' => 'cashRegister']);

    Route::get('/ramat', [RamatController::class, 'index'])->name('ramat.index');
    Route::get('/iscilik', [LaborController::class, 'index'])->name('labor.index');
    Route::get('/raporlar/musteri', [ReportController::class, 'customer'])->name('reports.customer');
    Route::get('/raporlar/musteri/pdf', [ReportController::class, 'customerPdf'])->name('reports.customer.pdf');

    // Atölye çıkışları: müşteriye, giriş fişinden bağımsız (resource rotalarından önce tanımlı olmalı)
    Route::prefix('atolye/cikislar')->name('workshop-deliveries.')->group(function () {
        Route::get('/', [WorkshopDeliveryController::class, 'index'])->name('index');
        Route::get('/yeni', [WorkshopDeliveryController::class, 'create'])->name('create');
        Route::post('/', [WorkshopDeliveryController::class, 'store'])->name('store');
        Route::get('/{delivery}/duzelt', [WorkshopDeliveryController::class, 'edit'])->name('edit');
        Route::put('/{delivery}', [WorkshopDeliveryController::class, 'update'])->name('update');
        Route::delete('/{delivery}', [WorkshopDeliveryController::class, 'destroy'])->name('destroy');
        Route::get('/{delivery}/fis', [WorkshopDeliveryController::class, 'receipt'])->name('receipt');
    });

    // Atölye girişleri
    Route::resource('atolye', WorkOrderController::class)
        ->names('work-orders')
        ->parameters(['atolye' => 'workOrder']);

    Route::post('/hareketler/{transaction}/mutabik', [TransactionController::class, 'reconcile'])->name('transactions.reconcile');
    Route::delete('/hareketler/{transaction}/mutabik', [TransactionController::class, 'unreconcile'])->name('transactions.unreconcile');

    Route::resource('hareketler', TransactionController::class)
        ->except('show')
        ->names('transactions')
        ->parameters(['hareketler' => 'transaction']);

    // Yedekleme (sadece yönetici)
    Route::middleware('admin')->prefix('yedekleme')->name('backups.')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/', [BackupController::class, 'store'])->name('store');
        Route::get('/{backupLog}/indir', [BackupController::class, 'download'])->name('download');
        Route::get('/google/baglan', [BackupController::class, 'connect'])->name('google.connect');
        Route::get('/google/callback', [BackupController::class, 'callback'])->name('google.callback');
        Route::delete('/google', [BackupController::class, 'disconnect'])->name('google.disconnect');
    });
});
