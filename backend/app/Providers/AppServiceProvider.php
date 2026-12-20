<?php

namespace App\Providers;

use App\Domains\Auth\Notifications\Channels\MailpitSmsChannel;
use App\Domains\Auth\Support\Digits;
use App\Domains\Ship\Providers\ParentServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
        Notification::extend('sms', function (): MailpitSmsChannel {
            abort_unless(app()->isLocal(), 503, __('auth.unavailable'));

            return new MailpitSmsChannel;
        });

        $limited = fn (Request $request, array $headers): JsonResponse => response()->json([
            'message' => __('auth.too_many_requests'),
        ], 429, $headers);

        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->ip())->response($limited));

        RateLimiter::for('login', function (Request $request) use ($limited): array {
            $limits = [Limit::perMinute(30)->by('ip:'.$request->ip())->response($limited)];
            $phone = Digits::normalize($request->input('phone'));

            if (is_string($phone) && preg_match('/^09[0-9]{9}$/D', $phone)) {
                $key = hash('sha256', $phone);
                $limits[] = $request->has('code')
                    ? Limit::perMinutes(2, 5)->by('check:'.$key)->response($limited)
                    : Limit::perMinute(1)->by('send:'.$key)->response($limited);
            }

            return $limits;
        });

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
