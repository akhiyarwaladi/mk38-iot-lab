<?php

use App\Http\Controllers\ParkingController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware('local.practicum')->group(function () {
    Route::get('/health', fn () => ['status' => 'ok', 'mode' => 'midtrans_sandbox', 'database' => DB::selectOne('select version() as version')->version]);
    Route::post('/sessions', [ParkingController::class, 'create']);
    Route::get('/sessions/{session}', [ParkingController::class, 'show'])->whereNumber('session');
    Route::post('/sessions/{session}/close', [ParkingController::class, 'close'])->whereNumber('session');
});

Route::post('/midtrans/notification', [ParkingController::class, 'notification']);
