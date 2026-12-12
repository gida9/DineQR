<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Restaurant\PortalController;
use App\Http\Middleware\EnsureRestaurantPermission;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::get('/register', [AuthController::class, 'registerForm'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/restaurants', [PortalController::class, 'index'])
        ->name('restaurants.index');

    Route::get(
        '/restaurants/{restaurant:slug}/dashboard',
        [PortalController::class, 'dashboard']
    )->middleware(
        EnsureRestaurantPermission::class.':dashboard.view'
    )->name('restaurants.dashboard');
});

require __DIR__.'/restaurant-management.php';

require __DIR__.'/menu-builder.php';

require __DIR__.'/customer-ordering.php';

require __DIR__.'/stations.php';

require __DIR__.'/reservations.php';

require __DIR__.'/billing.php';

require __DIR__.'/administration.php';

require __DIR__.'/drive-thru.php';

require __DIR__.'/vehicle-billing.php';

require __DIR__.'/live-operations.php';

require __DIR__.'/secure-billing.php';

require __DIR__.'/design-preview.php';

require __DIR__.'/customer-services.php';

require __DIR__.'/ratings.php';

require __DIR__.'/modifiers.php';

require __DIR__.'/employee-workspaces.php';
