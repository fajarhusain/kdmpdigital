<?php

use App\Modules\PublicPortal\Http\Controllers\AccountController;
use App\Modules\PublicPortal\Http\Controllers\AuthController;
use App\Modules\PublicPortal\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::get('/', [PortalController::class, 'home'])->name('portal.home');
    Route::get('/profil', [PortalController::class, 'profilePage'])->name('portal.profile');
    Route::get('/layanan', [PortalController::class, 'services'])->name('portal.services');
    Route::get('/minimarket', [PortalController::class, 'market'])->name('portal.market');
    Route::get('/lpg', [PortalController::class, 'lpg'])->name('portal.lpg');
    Route::get('/pupuk', [PortalController::class, 'fertilizer'])->name('portal.fertilizer');
    Route::get('/pengumuman', [PortalController::class, 'announcements'])->name('portal.announcements');
    Route::get('/pengumuman/{announcement}', [PortalController::class, 'announcement'])->name('portal.announcement');
    Route::get('/kontak', [PortalController::class, 'contact'])->name('portal.contact');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('portal.login');
    Route::post('/login', [AuthController::class, 'login'])->name('portal.login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('portal.register');
    Route::post('/register', [AuthController::class, 'register'])->name('portal.register.store');
    Route::get('/lupa-password', [AuthController::class, 'showForgotPassword'])->name('portal.password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendResetLink'])->name('portal.password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('portal.password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('portal.password.store');

    Route::middleware(['auth'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('portal.logout');
        Route::get('/akun', [AccountController::class, 'dashboard'])->name('portal.account');
        Route::post('/akun/pengaduan', [AccountController::class, 'storeComplaint'])->name('portal.complaint.store');
        Route::get('/akun/pengaduan/{complaint}', [AccountController::class, 'complaint'])->name('portal.complaint');
    });
});
