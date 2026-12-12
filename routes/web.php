<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\ReadinessController;
use Illuminate\Support\Facades\Route;

Route::get('/healthz', HealthController::class)->name('healthz');
Route::get('/readyz', ReadinessController::class)->name('readyz');

Route::get('/', function () {
    return view('welcome');
});
