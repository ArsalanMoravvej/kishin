<?php

namespace App\Providers;

use App\Domains\Auth\Notifications\Channels\MailpitSmsChannel;
use App\Domains\Auth\Notifications\Channels\SmsIrChannel;
use App\Domains\Auth\Support\Digits;
use App\Domains\Location\Contracts\MapProvider;
use App\Domains\Location\Services\NeshanMapProvider;
use App\Domains\Payment\Contracts\PaymentGateway;
use App\Domains\Payment\Exceptions\PaymentGatewayUnavailable;
use App\Domains\Payment\Gateways\SandboxPaymentGateway;
use App\Domains\Ship\Providers\ParentServiceProvider;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Telescope\TelescopeServiceProvider as TelescopePackageProvider;

class AppServiceProvider extends ParentServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MapProvider::class, NeshanMapProvider::class);
        $this->app->bind(PaymentGateway::class, function (): PaymentGateway {
            $gateway = config('payments.gateway') ?? ($this->app->environment(['local', 'testing']) ? 'sandbox' : null);

            return match ($gateway) {
                'sandbox' => $this->app->make(SandboxPaymentGateway::class),
                default => throw new PaymentGatewayUnavailable,
            };
        });

        if ($this->app->environment('local') && config('telescope.enabled') && class_exists(TelescopePackageProvider::class)) {
            $this->app->register(TelescopePackageProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('manage-menu', fn (User $user): Response => $user->can_manage_menu && $user->phone_verified_at !== null
            ? Response::allow()
            : Response::deny(__('menu.staff_only')));

        Notification::extend('sms', function (): MailpitSmsChannel|SmsIrChannel {
            if (app()->isLocal()) {
                return new MailpitSmsChannel;
            }

            return new SmsIrChannel;
        });

        $limited = fn (Request $request, array $headers): JsonResponse => response()->json([
            'message' => __('auth.too_many_requests'),
        ], 429, $headers);

        RateLimiter::for('geocode', fn (Request $request): Limit => Limit::perMinute(20)
            ->by($request->user() ? 'user:'.$request->user()->id : 'ip:'.$request->ip())->response($limited));

        RateLimiter::for('cart-validation', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($request->ip())->response($limited));

        RateLimiter::for('otp', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->ip())->response($limited));

        RateLimiter::for('staff-login', fn (Request $request): Limit => Limit::perMinute(5)
            ->by($request->ip())->response($limited));

        RateLimiter::for('verification', function (Request $request) use ($limited): array {
            $limits = [Limit::perMinute(30)->by('ip:'.$request->ip())->response($limited)];
            $phone = Digits::normalize($request->input('phone'));

            if (is_string($phone) && preg_match('/^09[0-9]{9}$/D', $phone)) {
                $limits[] = Limit::perMinutes(2, 5)->by('phone:'.hash('sha256', $phone))->response($limited);
            }

            return $limits;
        });
    }
}
