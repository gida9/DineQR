<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\VehicleBillingController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::prefix('restaurants/{restaurant:slug}')
    ->name('restaurants.')
    ->middleware([
        'auth',
        EnsureRestaurantPermission::class.':payments.manage',
    ])->group(function () {

        Route::get('/vehicle-bills', [
            VehicleBillingController::class, 'index'
        ])->name('vehicle-bills.index');

        Route::get('/vehicle-bills/{order}', [
            VehicleBillingController::class, 'show'
        ])->whereNumber('order')->name('vehicle-bills.show');

        Route::post('/vehicle-bills/{order}/pay', [
            VehicleBillingController::class, 'pay'
        ])->whereNumber('order')->name('vehicle-bills.pay');

        Route::post('/vehicle-bills/{order}/complete', [
            VehicleBillingController::class, 'complete'
        ])->whereNumber('order')->name('vehicle-bills.complete');

        Route::get('/payment-history', [
            VehicleBillingController::class, 'history'
        ])->name('payments.history');
    });
