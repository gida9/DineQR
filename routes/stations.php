<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\StationController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::prefix('restaurants/{restaurant:slug}/stations')
    ->name('restaurants.stations.')
    ->middleware([
        'auth',
        EnsureRestaurantPermission::class.':staff.manage'
    ])->group(function () {
        Route::get('/', [StationController::class, 'index'])
            ->name('index');

        Route::post('/', [StationController::class, 'create'])
            ->name('create');

        Route::post('/{kind}/{id}/disable', [
            StationController::class, 'disable'
        ])->whereNumber('id')->name('disable');

        Route::post('/{kind}/{id}/password', [
            StationController::class, 'password'
        ])->whereNumber('id')->name('password');
    });

Route::get('/station/{kind}/{code}', [
    StationController::class, 'open'
])->middleware('throttle:120,1')->name('stations.open');

Route::post('/station/{kind}/{code}/login', [
    StationController::class, 'login'
])->middleware('throttle:5,1')->name('stations.login');

Route::post('/station/{kind}/{code}/logout', [
    StationController::class, 'logout'
])->name('stations.logout');

Route::get('/station/kitchen/{code}/feed', [
    StationController::class, 'feed'
])->middleware('throttle:120,1')->name('stations.feed');

Route::post('/station/waiter/{code}/orders', [
    StationController::class, 'order'
])->middleware('throttle:30,1')->name('stations.order');

Route::post('/station/{kind}/{code}/orders/{order}/status', [
    StationController::class, 'transition'
])->middleware('throttle:60,1')
  ->whereNumber('order')->name('stations.transition');
