<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\SharedBillController;

Route::get('/shared-bill/{restaurant:slug}/{session}/unlock', [
    SharedBillController::class, 'unlock'
])->middleware(['signed', 'throttle:15,1'])
  ->whereNumber('session')
  ->name('customer.shared-bill.unlock');

Route::get('/shared-bill/{restaurant:slug}/{session}', [
    SharedBillController::class, 'show'
])->middleware('throttle:60,1')
  ->whereNumber('session')
  ->name('customer.shared-bill.show');
