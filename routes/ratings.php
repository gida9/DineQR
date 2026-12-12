<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\RatingController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::post(
    '/order/{reference}/rating',
    [RatingController::class, 'store']
)->middleware('throttle:10,1')
 ->name('customer.rating.store');

Route::get(
    '/restaurants/{restaurant:slug}/ratings',
    [RatingController::class, 'index']
)->middleware([
    'auth',
    EnsureRestaurantPermission::class.':reports.view'
])->name('restaurants.ratings.index');
