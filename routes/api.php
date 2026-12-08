<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RealisasiController;
use App\Http\Controllers\Api\TargetController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/realisasi/sync', [RealisasiController::class, 'sync']);
Route::get('/target/sync', [TargetController::class, 'sync']);
