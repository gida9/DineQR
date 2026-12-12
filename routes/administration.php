<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\AdministrationController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::prefix('restaurants/{restaurant:slug}')
    ->name('restaurants.')
    ->middleware('auth')
    ->group(function () {

        Route::prefix('staff')
            ->name('staff.')
            ->middleware(
                EnsureRestaurantPermission::class.':staff.manage'
            )->group(function () {

                Route::get('/', [
                    AdministrationController::class, 'staff'
                ])->name('index');

                Route::post('/', [
                    AdministrationController::class, 'createStaff'
                ])->name('create');

                Route::put('/{member}', [
                    AdministrationController::class, 'updateStaff'
                ])->whereNumber('member')->name('update');
            });

        Route::middleware(
            EnsureRestaurantPermission::class.':restaurant.manage'
        )->group(function () {

            Route::get('/settings', [
                AdministrationController::class, 'settings'
            ])->name('settings.index');

            Route::put('/settings', [
                AdministrationController::class, 'updateSettings'
            ])->name('settings.update');
        });
    });
