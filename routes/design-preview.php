<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\MenuBuilderController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::get(
    '/restaurants/{restaurant:slug}/design-preview',
    [MenuBuilderController::class, 'journeyPreview']
)->middleware([
    'auth',
    EnsureRestaurantPermission::class.':theme.manage',
])->name('restaurants.design-preview');
