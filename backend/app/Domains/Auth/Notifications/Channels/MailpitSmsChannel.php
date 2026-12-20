<?php

namespace App\Domains\Auth\Notifications\Channels;

use App\Domains\Auth\Notifications\ParentPhoneCode;
use App\Models\PhoneVerification;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

final class MailpitSmsChannel
{
    public function send(PhoneVerification $verification, ParentPhoneCode $notification): void
    {
        Mail::mailer('mailpit')->raw($notification->toSms($verification), function (Message $message) use ($verification, $notification) {
            $message->to($verification->phone.'@example.test')->subject($notification->subject());
        });
    }
}
