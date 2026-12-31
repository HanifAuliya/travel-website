<?php

use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\DeployHookController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KapalGerakController;
use App\Http\Controllers\DapurGerakController;
use App\Http\Controllers\KurirGerakController;
use App\Http\Controllers\PindahanGerakController;
use App\Http\Controllers\UmpetFotoController;
use App\Http\Controllers\UmpetGerakController;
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
// Telepon Rusak Gambar: gambar disimpan di cache file, nama berkasnya acak (20 huruf) jadi nggak bisa ditebak
Route::get('/game/telepon/gambar/{room}/{nama}', function (int $room, string $nama) {
    $isi = \App\Support\Game\Telepon::gudang()->get(\App\Support\Game\Telepon::kunciGambar($room, $nama));
    abort_unless($isi, 404);
    $jenis = str_starts_with($isi, 'RIFF') ? 'image/webp' : (str_starts_with($isi, "\xFF\xD8") ? 'image/jpeg' : 'image/png');

    return response($isi, 200, ['Content-Type' => $jenis, 'Cache-Control' => 'private, max-age=43200', 'X-Content-Type-Options' => 'nosniff']);
})->where(['room' => '[0-9]+', 'nama' => '[A-Za-z0-9]{20}'])->withoutMiddleware('web')->name('game.telepon.gambar');
Route::get('/game/umpet/foto/{photo}', UmpetFotoController::class)->whereNumber('photo')->withoutMiddleware('web')->name('game.umpet.foto');
Route::post('/game/kurir/gerak', KurirGerakController::class)->withoutMiddleware('web')->name('game.kurir.gerak');
Route::post('/game/pindahan/gerak', PindahanGerakController::class)->withoutMiddleware('web')->name('game.pindahan.gerak');
Route::post('/game/dapur/gerak', DapurGerakController::class)->withoutMiddleware('web')->name('game.dapur.gerak');
Route::post('/game/arena/gerak', \App\Http\Controllers\ArenaGerakController::class)->withoutMiddleware('web')->name('game.arena.gerak');
Route::post('/game/bos/gerak', \App\Http\Controllers\BosGerakController::class)->withoutMiddleware('web')->name('game.bos.gerak');
Route::post('/game/bola/gerak', \App\Http\Controllers\BolaGerakController::class)->withoutMiddleware('web')->name('game.bola.gerak');
Route::post('/game/pulau/gerak', \App\Http\Controllers\PulauGerakController::class)->withoutMiddleware('web')->name('game.pulau.gerak');
Route::post('/game/genset/gerak', \App\Http\Controllers\GensetGerakController::class)->withoutMiddleware('web')->name('game.genset.gerak');
Route::post('/game/senter/gerak', \App\Http\Controllers\SenterGerakController::class)->withoutMiddleware('web')->name('game.senter.gerak');
Route::post('/game/runtuh/gerak', \App\Http\Controllers\RuntuhGerakController::class)->withoutMiddleware('web')->name('game.runtuh.gerak');
Route::post('/game/pesta/gerak', \App\Http\Controllers\PestaGerakController::class)->withoutMiddleware('web')->name('game.pesta.gerak');
Route::post('/game/troli/gerak', \App\Http\Controllers\TroliGerakController::class)->withoutMiddleware('web')->name('game.troli.gerak');
Route::post('/game/rantai/gerak', \App\Http\Controllers\RantaiGerakController::class)->withoutMiddleware('web')->name('game.rantai.gerak');
Route::post('/game/nyaru/gerak', \App\Http\Controllers\NyaruGerakController::class)->withoutMiddleware('web')->name('game.nyaru.gerak');
Route::post('/game/nyaru/kulit', [\App\Http\Controllers\NyaruGerakController::class, 'simpan'])->withoutMiddleware('web')->name('game.nyaru.simpan');
Route::get('/game/nyaru/kulit/{pemain}', [\App\Http\Controllers\NyaruGerakController::class, 'lihat'])->whereNumber('pemain')->withoutMiddleware('web')->name('game.nyaru.kulit');
Route::post('/game/umpet/gerak', UmpetGerakController::class)->withoutMiddleware('web')->name('game.umpet.gerak'); // sama kayak Kapal Hantu: tanpa database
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
