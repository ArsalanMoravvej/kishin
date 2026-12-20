<?php

namespace App\Domains\Auth\Notifications;

final class PhoneVerificationCode extends ParentPhoneCode
{
    public function subject(): string
    {
        return __('auth.code_subject');
    }

    public function toSms(object $notifiable): string
    {
        return __('auth.code_body', ['code' => $this->code, 'seconds' => $this->seconds]);
    }
}
