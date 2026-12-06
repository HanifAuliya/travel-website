<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\NextTripController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/next-trip', NextTripController::class)->name('next-trip');
