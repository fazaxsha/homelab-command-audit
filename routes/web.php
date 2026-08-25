<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// SSO ringan — auto-login via token HMAC dari identity provider (portal/hub)
Route::get('/sso', [\App\Http\Controllers\SsoController::class, 'autoLogin'])->name('sso');

// Guest only
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Authenticated
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/commands', [DashboardController::class, 'commands'])->name('commands');
    Route::get('/stats', [DashboardController::class, 'stats'])->name('stats');
    Route::get('/live', [DashboardController::class, 'live'])->name('live');
    Route::get('/live/feed', [DashboardController::class, 'liveFeed'])->name('live.feed');
    Route::get('/sessions/{id}', [DashboardController::class, 'sessionDetail'])->name('sessions.show');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
