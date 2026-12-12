<?php

use App\Http\Controllers\Restaurant\MenuController;
use App\Http\Controllers\Restaurant\TableController;
use App\Http\Middleware\EnsureRestaurantPermission;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')
    ->prefix('restaurants/{restaurant:slug}')
    ->name('restaurants.')
    ->group(function () {
        Route::middleware(
            EnsureRestaurantPermission::class.':menu.manage'
        )->prefix('menu')->name('menu.')->group(function () {

            Route::get('/', [MenuController::class, 'index'])
                ->name('index');

            Route::post('/categories', [MenuController::class, 'storeCategory'])
                ->name('categories.store');

            Route::put('/categories/{category}', [MenuController::class, 'updateCategory'])
                ->whereNumber('category')->name('categories.update');

            Route::delete('/categories/{category}', [MenuController::class, 'destroyCategory'])
                ->whereNumber('category')->name('categories.destroy');

            Route::post('/products', [MenuController::class, 'storeProduct'])
                ->name('products.store');

            Route::put('/products/{product}', [MenuController::class, 'updateProduct'])
                ->whereNumber('product')->name('products.update');

            Route::patch('/products/{product}/toggle', [MenuController::class, 'toggleProduct'])
                ->whereNumber('product')->name('products.toggle');

            Route::delete('/products/{product}', [MenuController::class, 'destroyProduct'])
                ->whereNumber('product')->name('products.destroy');
        });

        Route::middleware(
            EnsureRestaurantPermission::class.':tables.manage'
        )->prefix('tables')->name('tables.')->group(function () {

            Route::get('/', [TableController::class, 'index'])
                ->name('index');

            Route::post('/', [TableController::class, 'store'])
                ->name('store');

            Route::patch('/{table}/toggle', [TableController::class, 'toggle'])
                ->whereNumber('table')->name('toggle');

            Route::delete('/{table}', [TableController::class, 'destroy'])
                ->whereNumber('table')->name('destroy');
        });
    });
