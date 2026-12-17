<?php

use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\DeployHookController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KapalGerakController;
use App\Http\Controllers\NextTripController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\SkdController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/next-trip', NextTripController::class)->name('next-trip');

// Latihan SKD CPNS bareng geng
Route::get('/skd', [SkdController::class, 'index'])->name('skd');
Route::get('/skd/{kode}', [SkdController::class, 'room'])->where('kode', '[A-Za-z]{4}')->name('skd.room');

// Game kumpul-kumpul: Penyusup, Malam di Desa, Tebak Gaya
Route::get('/game', [GameController::class, 'index'])->name('game');
Route::get('/game/{kode}', [GameController::class, 'room'])->where('kode', '[A-Za-z]{4}')->name('game.room');
// Kapal Hantu: kirim & ambil posisi semua pemain. Wajib nol query database (cuma cache file), karena dipanggil ±4×/detik per pemain
Route::post('/game/kapal/gerak', KapalGerakController::class)->withoutMiddleware('web')->name('game.kapal.gerak'); // sengaja tanpa throttle: limiter-nya nyatet ke database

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

// Deploy hook untuk hosting tanpa SSH (lihat DeployHookController & .github/workflows/deploy.yml)
Route::post('/_deploy/{action}', DeployHookController::class)
    ->whereIn('action', ['status', 'package', 'down', 'finish', 'seed', 'up'])
    // Tanpa grup web: sesi & cache database belum ada sebelum migrasi pertama. Token diperiksa di controller.
    ->withoutMiddleware('web')
    ->name('deploy.hook');
