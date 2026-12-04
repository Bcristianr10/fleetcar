<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MicrosoftAuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('login', [LoginController::class, 'login'])->name('login');
    Route::post('login', [LoginController::class, 'authenticate'])->middleware('throttle:6,1')->name('login.post');
    Route::get('auth/microsoft', [MicrosoftAuthController::class, 'redirect'])->name('auth.microsoft.redirect');
    Route::get('portal/auth/microsoft/callback', [MicrosoftAuthController::class, 'callback'])->name('auth.microsoft.callback');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', fn () => redirect(auth()->user()->homePath()))->name('home');
    Route::view('requests', 'requests.index')->name('requests.index');
    Route::post('logout', [LoginController::class, 'logout'])->name('logout');
});
