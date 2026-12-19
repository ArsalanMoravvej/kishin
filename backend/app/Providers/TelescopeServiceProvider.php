<?php

namespace App\Providers;

use App\Domains\Ship\Providers\TelescopeServiceProvider as TelescopeApplicationServiceProvider;
use Illuminate\Support\Facades\Schedule;
use Laravel\Telescope\Telescope;

class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    public function register(): void
    {
        $sensitiveFields = [
            '_token', 'password', 'password_confirmation', 'current_password',
            'otp', 'token', 'access_token', 'refresh_token', 'tracking_token',
            'phone', 'mobile', 'address', 'card_number', 'cvv2',
        ];

        Telescope::hideRequestParameters($sensitiveFields);
        Telescope::hideResponseParameters($sensitiveFields);
        Telescope::hideRequestHeaders([
            'authorization', 'cookie', 'set-cookie', 'x-api-key',
            'x-csrf-token', 'x-xsrf-token',
        ]);
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            Schedule::command('telescope:prune --hours=24')->daily();
        }
    }
}
