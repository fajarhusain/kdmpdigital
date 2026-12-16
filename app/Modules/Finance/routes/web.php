<?php

use App\Modules\Finance\Http\Controllers\FinanceExportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/admin/keuangan/export/pdf', [FinanceExportController::class, 'pdf'])->name('finance.export.pdf');
    Route::get('/admin/keuangan/export/excel', [FinanceExportController::class, 'excel'])->name('finance.export.excel');
});
