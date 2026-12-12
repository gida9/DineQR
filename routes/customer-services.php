<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\CustomerOrderController;
use App\Http\Controllers\Restaurant\StationController;

Route::post('/q/{token}/service-request', [
    CustomerOrderController::class, 'requestService'
])->middleware('throttle:20,1')
  ->name('customer.service.request');

Route::post('/station/waiter/{code}/services/{serviceRequest}/resolve', [
    StationController::class, 'resolveService'
])->whereNumber('serviceRequest')
  ->middleware('throttle:60,1')
  ->name('stations.services.resolve');
