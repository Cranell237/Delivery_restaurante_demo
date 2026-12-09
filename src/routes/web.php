<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\FindRestaurantController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderHistoryController;
use App\Http\Controllers\OrderReceiptController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StorefrontController;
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

    // Fase 8: tablero e historial (admin/staff) y "Mis entregas" (repartidor).
    Route::middleware('role:admin,staff')->group(function () {
        Route::view('/admin/orders', 'staff.orders.board')->name('orders.board');
        Route::get('/admin/orders/history', OrderHistoryController::class)->name('orders.index');
    });

    Route::view('/deliveries', 'courier.deliveries.index')
        ->middleware('role:courier')
        ->name('deliveries.index');

    // Cliente (Fases 7 y 9): checkout, mis pedidos, seguimiento y direcciones.
    Route::middleware('role:customer')->group(function () {
        Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('checkout');
        Route::get('/orders', [StorefrontController::class, 'orders'])->name('orders.mine');
        Route::resource('addresses', AddressController::class)->only(['index', 'store', 'update', 'destroy']);
    });
    Route::get('/orders/{order}', [StorefrontController::class, 'order'])->name('orders.show');
    Route::get('/orders/{order}/receipt', OrderReceiptController::class)->name('orders.receipt');

    /*
    | Panel del restaurante (Fase 6). Las Policies deciden el detalle;
    | el middleware de rol corta antes a clientes y repartidores.
    */
    Route::prefix('admin')->name('admin.')->group(function () {
        // RF-CFG-03: admin y staff pueden pausar.
        Route::patch('settings/pause', [Admin\SettingsController::class, 'togglePause'])
            ->middleware('role:admin,staff')->name('settings.pause');

        // RF-MEN-03: staff también marca productos como agotados.
        Route::patch('products/{product}/availability', [Admin\ProductController::class, 'toggleAvailability'])
            ->middleware('role:admin,staff')->name('products.availability');

        Route::middleware('role:admin')->group(function () {
            Route::get('dashboard', Admin\DashboardController::class)->name('dashboard');   // Fase 11
            Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::put('settings/hours', [Admin\SettingsController::class, 'updateHours'])->name('settings.hours');

            Route::resource('zones', Admin\DeliveryZoneController::class)->only(['store', 'update', 'destroy']);

            Route::get('menu', [Admin\MenuController::class, 'index'])->name('menu.index');
            Route::resource('categories', Admin\CategoryController::class)->only(['store', 'update', 'destroy']);
            Route::resource('products', Admin\ProductController::class)->except(['index', 'show']);

            Route::scopeBindings()->group(function () {
                Route::post('products/{product}/groups', [Admin\ModifierGroupController::class, 'store'])->name('groups.store');
                Route::put('products/{product}/groups/{modifierGroup}', [Admin\ModifierGroupController::class, 'update'])->name('groups.update');
                Route::delete('products/{product}/groups/{modifierGroup}', [Admin\ModifierGroupController::class, 'destroy'])->name('groups.destroy');
                Route::post('products/{product}/groups/{modifierGroup}/options', [Admin\ModifierGroupController::class, 'storeOption'])->name('options.store');
                Route::delete('products/{product}/groups/{modifierGroup}/options/{option}', [Admin\ModifierGroupController::class, 'destroyOption'])->name('options.destroy');
            });

            Route::resource('users', Admin\UserController::class)->except(['show', 'destroy']);
            Route::patch('users/{user}/status', [Admin\UserController::class, 'toggleStatus'])->name('users.status');
        });
    });
});

require __DIR__.'/auth.php';
