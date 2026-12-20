<?php

use App\Domains\Auth\Http\Controllers\RegisterController;
use Illuminate\Support\Facades\Route;

Route::post('v1/auth/register', RegisterController::class)
    ->middleware('throttle:registration')
    ->name('auth.register');
