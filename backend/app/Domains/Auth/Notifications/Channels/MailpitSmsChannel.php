<?php

namespace App\Domains\Auth\Notifications\Channels;

use App\Domains\Auth\Notifications\RegistrationCode;
use App\Models\User;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

final class MailpitSmsChannel
{
    public function send(User $user, RegistrationCode $notification): void
    {
        Mail::mailer('mailpit')->raw($notification->toSms($user), function (Message $message) use ($user) {
            $message->to($user->phone.'@example.test')->subject(__('auth.code_subject'));
        });
    }
}
