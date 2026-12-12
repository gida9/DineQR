<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\CustomerOrderController;
use App\Http\Controllers\Restaurant\TableQrController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::get('/q/{token}', [
    CustomerOrderController::class, 'landing'
])->middleware('throttle:120,1')
  ->name('customer.table.menu');

Route::post('/q/{token}/orders', [
    CustomerOrderController::class, 'store'
])->middleware('throttle:15,1')
  ->name('customer.order.store');

Route::get('/order/{reference}', [
    CustomerOrderController::class, 'show'
])->middleware('throttle:120,1')
  ->name('customer.order.show');

Route::get(
    '/restaurants/{restaurant:slug}/tables/{table}/qr',
    [TableQrController::class, 'image']
)->middleware([
    'auth',
    EnsureRestaurantPermission::class.':tables.manage',
])->whereNumber('table')->name('restaurants.tables.qr');


Route::get('/q/{token}/menu', [
    CustomerOrderController::class, 'menu'
])->middleware('throttle:120,1')
  ->name('customer.table.browse');

Route::get('/q/{token}/bill', [
    CustomerOrderController::class, 'bill'
])->middleware('throttle:120,1')
  ->name('customer.table.bill');
