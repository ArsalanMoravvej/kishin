<?php

namespace App\Domains\Auth\Notifications;

final class LoginCode extends ParentPhoneCode
{
    public function subject(): string
    {
        return __('auth.login_code_subject');
    }

    public function toSms(object $notifiable): string
    {
        return __('auth.login_code_body', ['code' => $this->code, 'seconds' => $this->seconds]);
    }
}
