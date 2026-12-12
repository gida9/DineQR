<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Restaurant\ModifierController;
use App\Http\Middleware\EnsureRestaurantPermission;

Route::middleware([
    'auth',
    EnsureRestaurantPermission::class.':menu.manage',
])->prefix(
    'restaurants/{restaurant:slug}/menu/products/{product}/options'
)->name('restaurants.modifiers.')
 ->where(['product' => '[0-9]+'])
 ->group(function () {

    Route::get('/', [
        ModifierController::class, 'index'
    ])->name('index');

    Route::post('/groups', [
        ModifierController::class, 'storeGroup'
    ])->name('groups.store');

    Route::put('/groups/{group}', [
        ModifierController::class, 'updateGroup'
    ])->whereNumber('group')->name('groups.update');

    Route::patch('/groups/{group}/status', [
        ModifierController::class, 'setGroupStatus'
    ])->whereNumber('group')->name('groups.status');

    Route::delete('/groups/{group}', [
        ModifierController::class, 'destroyGroup'
    ])->whereNumber('group')->name('groups.destroy');

    Route::post('/groups/{group}/options', [
        ModifierController::class, 'storeOption'
    ])->whereNumber('group')->name('options.store');

    Route::put('/groups/{group}/options/{option}', [
        ModifierController::class, 'updateOption'
    ])->whereNumber(['group', 'option'])->name('options.update');

    Route::delete('/groups/{group}/options/{option}', [
        ModifierController::class, 'destroyOption'
    ])->whereNumber(['group', 'option'])->name('options.destroy');
});
