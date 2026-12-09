<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\IndexController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\OrderStatusController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\OrderReceiptController;
use Illuminate\Support\Facades\Route;

/*
| API REST (caso práctico U3 T4). Sin estado: cada petición trae su token
| "Authorization: Bearer …" de Sanctum, y el restaurante sale de ese token
| (middleware api.tenant). Todas las respuestas son JSON. Prefijo: /api.
*/

Route::get('/', IndexController::class)->name('api.index');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:6,1')
    ->name('api.login');

Route::middleware(['auth:sanctum', 'api.tenant'])->name('api.')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/me', [AuthController::class, 'me'])->name('me');

    Route::get('/productos', [ProductController::class, 'index'])->name('products.index');

    Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/pedidos', [OrderController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('orders.store');
    Route::get('/pedidos/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::put('/pedidos/{order}/estado', OrderStatusController::class)->name('orders.status');
    Route::get('/pedidos/{order}/comprobante', OrderReceiptController::class)->name('orders.receipt');
});
