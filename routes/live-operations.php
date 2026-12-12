<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\OrderManagementController;
use App\Http\Controllers\Restaurant\StationController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::prefix('restaurants/{restaurant:slug}/orders')
    ->name('restaurants.orders.')
    ->middleware('auth')
    ->group(function () {

        Route::get('/{order}', [
            OrderManagementController::class, 'show'
        ])->middleware(
            EnsureRestaurantPermission::class.':orders.view'
        )->whereNumber('order')->name('show');

        Route::post('/{order}/manage', [
            OrderManagementController::class, 'update'
        ])->middleware(
            EnsureRestaurantPermission::class.':orders.manage'
        )->whereNumber('order')->name('manage');
    });

Route::get('/station/waiter/{code}/feed', [
    StationController::class, 'waiterFeed'
])->middleware('throttle:120,1')
  ->name('stations.waiter-feed');
