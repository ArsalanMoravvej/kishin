<?php

namespace App\Domains\Auth\Notifications;

use App\Domains\Ship\Notifications\ParentNotification;

abstract class ParentPhoneCode extends ParentNotification
{
    public function __construct(
        protected readonly string $code,
        protected readonly int $seconds,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['sms'];
    }

    public function token(): string
    {
        return $this->code;
    }

    abstract public function toSms(object $notifiable): string;

    abstract public function subject(): string;
}
