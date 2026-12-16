<?php

use App\Modules\Core\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'signed'])->group(function () {
    Route::get('/dokumen/{document}', DocumentController::class)->name('documents.show');
});
