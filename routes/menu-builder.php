<?php

use App\Http\Controllers\Restaurant\MenuBuilderController;
use App\Http\Middleware\EnsureRestaurantPermission;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
    EnsureRestaurantPermission::class.':theme.manage',
])->prefix('restaurants/{restaurant:slug}/builder')
  ->name('restaurants.builder.')
  ->group(function () {
      Route::get('/', [MenuBuilderController::class, 'edit'])
          ->name('edit');

      Route::put('/', [MenuBuilderController::class, 'update'])
          ->name('update');

      Route::get('/preview', [MenuBuilderController::class, 'preview'])
          ->name('preview');

      Route::post('/publish', [MenuBuilderController::class, 'publish'])
          ->name('publish');
  });

Route::get('/m/{restaurant:slug}', [
    MenuBuilderController::class, 'publicMenu'
])->middleware('throttle:120,1')->name('customer.menu');
