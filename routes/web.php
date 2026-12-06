<?php

use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NextTripController;
use App\Http\Controllers\SkdController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/next-trip', NextTripController::class)->name('next-trip');

// Latihan SKD CPNS bareng geng
Route::get('/skd', [SkdController::class, 'index'])->name('skd');
Route::get('/skd/{kode}', [SkdController::class, 'room'])->where('kode', '[A-Za-z]{4}')->name('skd.room');

// Halaman admin geng
Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'show'])->name('login');
        Route::post('login', [LoginController::class, 'login'])->name('login.kirim');
    });
    Route::middleware('auth')->group(function () {
        Route::post('logout', [LoginController::class, 'logout'])->name('logout');
        Route::get('{resource?}', PanelController::class)->name('admin');
    });
});
