<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\BillingController;
use App\Http\Controllers\Restaurant\OperationsController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::prefix('restaurants/{restaurant:slug}')
    ->name('restaurants.')
    ->middleware('auth')
    ->group(function () {

        Route::middleware(
            EnsureRestaurantPermission::class.':payments.manage'
        )->prefix('billing')
         ->name('billing.')
         ->group(function () {

            Route::get('/', [BillingController::class, 'index'])
                ->name('index');

            Route::get('/{session}', [
                BillingController::class, 'show'
            ])->whereNumber('session')->name('show');

            Route::post('/{session}/pay', [
                BillingController::class, 'pay'
            ])->whereNumber('session')->name('pay');

            Route::post('/{session}/shares', [\App\Http\Controllers\Restaurant\FixedShareController::class, 'create'])->whereNumber('session')->name('shares.create');
            Route::post('/{session}/shares/{share}/pay', [\App\Http\Controllers\Restaurant\FixedShareController::class, 'pay'])->whereNumber('session')->whereNumber('share')->name('shares.pay');
            Route::post('/{session}/shares/cancel', [\App\Http\Controllers\Restaurant\FixedShareController::class, 'cancel'])->whereNumber('session')->name('shares.cancel');
            Route::post('/{session}/close', [
                BillingController::class, 'close'
            ])->whereNumber('session')->name('close');
        });

        Route::get('/orders', [
            OperationsController::class, 'index'
        ])->middleware(
            EnsureRestaurantPermission::class.':orders.view'
        )->name('orders.index');

        Route::middleware(
            EnsureRestaurantPermission::class.':reports.view'
        )->group(function () {

            Route::get('/reports', [
                OperationsController::class, 'reports'
            ])->name('reports.index');

            Route::get('/reports/export', [
                OperationsController::class, 'export'
            ])->name('reports.export');
        });
    });
