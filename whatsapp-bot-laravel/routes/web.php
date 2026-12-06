<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WhatsAppSessionController;
use Illuminate\Support\Facades\Route;

// ==================== Public pages ====================
Route::view('/', 'home')->name('home');
Route::view('/features', 'features')->name('features');
Route::view('/how-it-works', 'how-it-works')->name('how-it-works');
Route::view('/pricing', 'pricing')->name('pricing');

// ==================== Guests only ====================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');

    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:10,1')->name('password.update');
});

// ==================== Logged-in users ====================
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Profile & security
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // WhatsApp sessions (one bot per linked number)
    Route::get('/sessions/{id}/qr', [WhatsAppSessionController::class, 'getQrCode'])->name('sessions.qr');
    Route::post('/sessions/{id}/reconnect', [WhatsAppSessionController::class, 'reconnect'])
        ->middleware('throttle:10,1')->name('sessions.reconnect');
    Route::post('/sessions/{id}/pairing-code', [WhatsAppSessionController::class, 'pairingCode'])
        ->middleware('throttle:5,1')->name('sessions.pairing-code');
    Route::resource('sessions', WhatsAppSessionController::class)->except(['edit', 'update']);
});
