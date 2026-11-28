<?php

use App\Http\Controllers\PaymentPageController;
use Illuminate\Support\Facades\Route;

Route::middleware('local.practicum')->group(function () {
    Route::get('/health', fn () => ['status' => 'ok', 'mode' => 'midtrans_sandbox']);
    Route::get('/', [PaymentPageController::class, 'index']);
    Route::get('/p/{session}', [PaymentPageController::class, 'show'])->whereNumber('session');
    Route::post('/p/{session}/charge', [PaymentPageController::class, 'charge'])->whereNumber('session');
    Route::post('/p/{session}/sync', [PaymentPageController::class, 'sync'])->whereNumber('session');
});
