<?php

namespace App\Providers;

use App\Domains\Auth\Notifications\Channels\MailpitSmsChannel;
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

        RateLimiter::for('registration', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($request->ip())
            ->response(fn (Request $request, array $headers): JsonResponse => response()->json([
                'message' => __('auth.too_many_requests'),
            ], 429, $headers)));
    }
}
