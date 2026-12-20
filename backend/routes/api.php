<?php

use App\Domains\Auth\Http\Controllers\LoginController;
use App\Domains\Auth\Http\Controllers\RegisterController;
use App\Domains\Auth\Http\Controllers\VerifyController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->name('auth.')->group(function () {
    Route::post('register', RegisterController::class)
        ->middleware('throttle:registration')
        ->name('register');

    Route::post('verify', VerifyController::class)
        ->middleware('throttle:verification')
        ->name('verify');

    Route::post('login', LoginController::class)
        ->middleware(['web', 'throttle:login'])
        ->name('login');
});
