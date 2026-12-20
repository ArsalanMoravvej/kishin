<?php

namespace App\Domains\Auth\Notifications;

use App\Domains\Ship\Notifications\ParentNotification;

final class RegistrationCode extends ParentNotification
{
    public function __construct(
        private readonly string $code,
        private readonly int $seconds,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['sms'];
    }

    public function toSms(object $notifiable): string
    {
        return __('auth.code_body', ['code' => $this->code, 'seconds' => $this->seconds]);
    }
}
