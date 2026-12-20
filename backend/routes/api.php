<?php

use App\Domains\Auth\Http\Controllers\LogoutController;
use App\Domains\Auth\Http\Controllers\MeController;
use App\Domains\Auth\Http\Controllers\OtpController;
use App\Domains\Auth\Http\Controllers\VerifyController;
use App\Domains\Menu\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->name('auth.')->middleware('web')->group(function () {
    Route::post('otp', OtpController::class)->middleware('throttle:otp')->name('otp');
    Route::post('verify', VerifyController::class)->middleware('throttle:verification')->name('verify');
    Route::get('me', MeController::class)->name('me');
    Route::post('logout', LogoutController::class)->name('logout');
});

Route::get('v1/menu', MenuController::class)->name('menu.index');
