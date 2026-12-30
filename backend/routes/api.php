<?php

use App\Domains\Auth\Http\Controllers\GetStaffSessionController;
use App\Domains\Auth\Http\Controllers\LoginStaffController;
use App\Domains\Auth\Http\Controllers\LogoutController;
use App\Domains\Auth\Http\Controllers\LogoutStaffController;
use App\Domains\Auth\Http\Controllers\MeController;
use App\Domains\Auth\Http\Controllers\OtpController;
use App\Domains\Auth\Http\Controllers\VerifyController;
use App\Domains\Cart\Http\Controllers\CreatePromoCodeController;
use App\Domains\Cart\Http\Controllers\ListPromoCodesController;
use App\Domains\Cart\Http\Controllers\UpdatePromoCodeController;
use App\Domains\Cart\Http\Controllers\ValidateCartController;
use App\Domains\Checkout\Http\Controllers\ReviewPickupCheckoutController;
use App\Domains\Customer\Http\Controllers\CreateAddressController;
use App\Domains\Customer\Http\Controllers\DeleteAddressController;
use App\Domains\Customer\Http\Controllers\GetAddressesController;
use App\Domains\Customer\Http\Controllers\GetProfileController;
use App\Domains\Customer\Http\Controllers\SetDefaultAddressController;
use App\Domains\Customer\Http\Controllers\UpdateAddressController;
use App\Domains\Customer\Http\Controllers\UpdateProfileController;
use App\Domains\Location\Http\Controllers\GeocodeController;
use App\Domains\Location\Http\Controllers\ReverseGeocodeController;
use App\Domains\Menu\Http\Controllers\AdminMenuController;
use App\Domains\Menu\Http\Controllers\CreateMenuCategoryController;
use App\Domains\Menu\Http\Controllers\CreateMenuProductController;
use App\Domains\Menu\Http\Controllers\FeaturedMenuController;
use App\Domains\Menu\Http\Controllers\MenuController;
use App\Domains\Menu\Http\Controllers\UpdateMenuProductController;
use App\Domains\Menu\Http\Controllers\UpdateMenuProductPricingController;
use App\Domains\Menu\Http\Controllers\UploadMenuProductPhotosController;
use App\Domains\Menu\Http\Middleware\RequireMenuAccess;
use App\Domains\Order\Http\Controllers\CreatePickupOrderController;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/auth')->name('auth.')->middleware('web')->group(function () {
    Route::post('otp', OtpController::class)->middleware('throttle:otp')->name('otp');
    Route::post('verify', VerifyController::class)->middleware('throttle:verification')->name('verify');
    Route::get('me', MeController::class)->name('me');
    Route::post('logout', LogoutController::class)->name('logout');
});

Route::prefix('v1/customer')->name('customer.')->middleware('web')->group(function () {
    Route::get('profile', GetProfileController::class)->name('profile.show');
    Route::put('profile', UpdateProfileController::class)->name('profile.update');
    Route::get('addresses', GetAddressesController::class)->name('addresses.index');
    Route::post('addresses', CreateAddressController::class)->name('addresses.store');
    Route::patch('addresses/{address}/default', SetDefaultAddressController::class)->whereNumber('address')->name('addresses.default');
    Route::put('addresses/{address}', UpdateAddressController::class)->whereNumber('address')->name('addresses.update');
    Route::delete('addresses/{address}', DeleteAddressController::class)->whereNumber('address')->name('addresses.destroy');
});

Route::prefix('v1/location')->name('location.')->middleware(['web', 'throttle:geocode'])->group(function () {
    Route::post('geocode', GeocodeController::class)->name('geocode');
    Route::post('reverse-geocode', ReverseGeocodeController::class)->name('reverse-geocode');
});

Route::prefix('v1/menu')->name('menu.')->group(function () {
    Route::get('/', MenuController::class)->name('index');
    Route::get('featured', FeaturedMenuController::class)->name('featured');
});

Route::prefix('v1/cart')->name('cart.')->group(function () {
    Route::post('validate', ValidateCartController::class)
        ->middleware([EncryptCookies::class, StartSession::class, 'throttle:cart-validation'])
        ->name('validate');
});

Route::prefix('v1/checkout')->name('checkout.')->middleware('web')->group(function () {
    Route::post('pickup/review', ReviewPickupCheckoutController::class)
        ->middleware('throttle:cart-validation')
        ->name('pickup.review');
});

Route::prefix('v1/orders')->name('orders.')->middleware(['web', 'throttle:cart-validation'])->group(function () {
    Route::post('/', CreatePickupOrderController::class)->name('store');
});

Route::prefix('v1/admin/session')->name('admin.session.')->middleware('web')->group(function () {
    Route::get('/', GetStaffSessionController::class)->name('show');
    Route::post('login', LoginStaffController::class)->middleware('throttle:staff-login')->name('login');
    Route::post('logout', LogoutStaffController::class)->name('logout');
});

Route::prefix('v1/admin/menu')->name('admin.menu.')->middleware(['web', RequireMenuAccess::class])->group(function () {
    Route::get('/', AdminMenuController::class)->name('index');
    Route::post('categories', CreateMenuCategoryController::class)->name('categories.store');
    Route::post('products/{productSlug}/photos', UploadMenuProductPhotosController::class)->name('products.photos.store');
    Route::put('products/{productSlug}', UpdateMenuProductController::class)->name('products.update');
    Route::put('products/{productSlug}/pricing', UpdateMenuProductPricingController::class)->name('products.pricing.update');
    Route::post('categories/{categorySlug}/products', CreateMenuProductController::class)->name('products.store');
});

Route::prefix('v1/admin/promo-codes')->name('admin.promo-codes.')->middleware('web')->group(function () {
    Route::get('/', ListPromoCodesController::class)->name('index');
    Route::post('/', CreatePromoCodeController::class)->name('store');
    Route::put('{promoCode}', UpdatePromoCodeController::class)->whereNumber('promoCode')->name('update');
});
