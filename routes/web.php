<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/dineqr.php';


Route::post('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);

    session()->put('dineqr_locale', $locale);

    return back();
})->whereIn('locale', ['ar', 'en'])
  ->middleware('throttle:30,1')
  ->name('dineqr.language');
