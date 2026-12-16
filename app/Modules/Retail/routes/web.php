<?php

use App\Modules\Retail\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/admin/struk/{sale}', ReceiptController::class)
        ->name('retail.receipt');
});
