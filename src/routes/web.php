<?php

use App\Http\Controllers\FindRestaurantController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// "/" → landing (dominio central) o portada del restaurante (subdominio).
Route::get('/', HomeController::class)->name('home');

/*
| Dominio central (localhost:8002)
*/
Route::middleware('central')->group(function () {
    Route::post('find-restaurant', FindRestaurantController::class)->name('tenants.find');
});

/*
| Subdominio de un restaurante ({slug}.localhost:8002)
*/
Route::middleware(['tenant', 'auth'])->group(function () {
    // Compatibilidad con Breeze: /dashboard lleva al inicio de cada rol (RF-AUT-07).
    Route::get('/dashboard', fn (Request $request) => redirect()->route($request->user()->homeRoute()))
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Pantallas de inicio por rol. Se reemplazan en las fases 8 (tablero y reparto).
    Route::view('/admin/orders', 'staff.orders.board')
        ->middleware('role:admin,staff')
        ->name('orders.board');

    Route::view('/deliveries', 'courier.deliveries.index')
        ->middleware('role:courier')
        ->name('deliveries.index');
});

require __DIR__.'/auth.php';
