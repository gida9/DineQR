<?php

use App\Http\Controllers\Restaurant\EmployeeWorkspaceController;
use App\Http\Middleware\EnsureRestaurantPermission;
use Illuminate\Support\Facades\Route;

/*
| Authenticated employee workspaces.
| Station-code screens remain in routes/stations.php and are unchanged.
*/

Route::prefix('restaurants/{restaurant:slug}/work')
    ->name('restaurants.work.')
    ->middleware('auth')
    ->group(function () {

        Route::middleware(
            EnsureRestaurantPermission::class.':kitchen.manage'
        )->prefix('kitchen')
         ->name('kitchen')
         ->group(function () {

            Route::get('/', [EmployeeWorkspaceController::class, 'kitchen'])->name('');

            Route::get('/feed', [
                EmployeeWorkspaceController::class, 'kitchenFeed'
            ])->middleware('throttle:120,1')->name('.feed');

            Route::post('/orders/{order}/status', [
                EmployeeWorkspaceController::class, 'kitchenStatus'
            ])->whereNumber('order')
              ->middleware('throttle:60,1')
              ->name('.status');
        });

        Route::middleware(
            EnsureRestaurantPermission::class.':orders.create'
        )->prefix('waiter')
         ->name('waiter')
         ->group(function () {

            Route::get('/', [EmployeeWorkspaceController::class, 'waiter'])->name('');

            Route::get('/feed', [
                EmployeeWorkspaceController::class, 'waiterFeed'
            ])->middleware('throttle:120,1')->name('.feed');

            Route::post('/orders', [
                EmployeeWorkspaceController::class, 'waiterOrder'
            ])->middleware('throttle:30,1')->name('.orders');

            Route::post('/orders/{order}/status', [
                EmployeeWorkspaceController::class, 'waiterStatus'
            ])->whereNumber('order')
              ->middleware('throttle:60,1')
              ->name('.status');

            Route::post('/services/{serviceRequest}/resolve', [
                EmployeeWorkspaceController::class, 'resolveService'
            ])->whereNumber('serviceRequest')
              ->middleware('throttle:60,1')
              ->name('.services.resolve');
        });

        Route::get('/cashier', [
            EmployeeWorkspaceController::class, 'cashier'
        ])->middleware(
            EnsureRestaurantPermission::class.':payments.manage'
        )->name('cashier');
    });
