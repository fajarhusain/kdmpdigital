<?php

use App\Modules\Core\Http\Controllers\DocumentController;
use App\Modules\Core\Http\Controllers\PersonIdentityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'signed'])->group(function () {
    Route::get('/dokumen/{document}', DocumentController::class)->name('documents.show');
});

Route::middleware(['web', 'auth', 'can:people.nik.view'])->group(function () {
    Route::get('/admin/warga/{person}/nik', PersonIdentityController::class)->name('people.nik');
});
