<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\ReservationController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::prefix('restaurants/{restaurant:slug}/reservations')
    ->name('restaurants.reservations.')
    ->middleware([
        'auth',
        EnsureRestaurantPermission::class.':tables.manage',
    ])->group(function () {

        Route::get('/', [ReservationController::class, 'index'])
            ->name('index');

        Route::post('/{table}', [
            ReservationController::class, 'reserve'
        ])->whereNumber('table')->name('reserve');

        Route::delete('/{table}', [
            ReservationController::class, 'release'
        ])->whereNumber('table')->name('release');
    });
