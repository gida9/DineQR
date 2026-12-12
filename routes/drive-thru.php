<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\DriveThruController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::prefix('restaurants/{restaurant:slug}/drive-thru')
    ->name('restaurants.drive-thru.')
    ->middleware('auth')
    ->group(function () {

        Route::get('/', [
            DriveThruController::class, 'index'
        ])->middleware(
            EnsureRestaurantPermission::class.':orders.manage'
        )->name('index');

        Route::middleware(
            EnsureRestaurantPermission::class.':tables.manage'
        )->group(function () {

            Route::post('/links', [
                DriveThruController::class, 'generate'
            ])->name('generate');

            Route::post('/links/{link}/disable', [
                DriveThruController::class, 'disable'
            ])->whereNumber('link')->name('disable');

            Route::get('/links/{link}/qr', [
                DriveThruController::class, 'qr'
            ])->whereNumber('link')->name('qr');
        });

        Route::post('/orders/{order}/collect', [
            DriveThruController::class, 'collect'
        ])->middleware(
            EnsureRestaurantPermission::class.':orders.manage'
        )->whereNumber('order')->name('collect');
    });

Route::get('/drive/{token}', [
    DriveThruController::class, 'menu'
])->middleware('throttle:120,1')
  ->name('drive-thru.menu');

Route::post('/drive/{token}/orders', [
    DriveThruController::class, 'order'
])->middleware('throttle:15,1')
  ->name('drive-thru.order');
