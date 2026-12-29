<?php

namespace App\Domains\Auth\Notifications\Channels;

use App\Domains\Auth\Notifications\ParentPhoneCode;
use App\Models\PhoneVerification;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class SmsIrChannel
{
    public function send(PhoneVerification $verification, ParentPhoneCode $notification): void
    {
        $key = config('services.smsir.key');
        $templateId = filter_var(config('services.smsir.otp_template_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        abort_unless(is_string($key) && $key !== '' && $templateId !== false, 503, __('auth.unavailable'));

        try {
            $response = Http::withHeaders(['X-API-KEY' => $key])->acceptJson()
                ->withoutRedirecting()->connectTimeout(3)->timeout(8)
                ->post('https://api.sms.ir/v1/send/verify', [
                    'mobile' => substr($verification->phone, 1),
                    'templateId' => $templateId,
                    'parameters' => [['name' => 'Code', 'value' => $notification->token()]],
                ]);
        } catch (ConnectionException) {
            abort(503, __('auth.unavailable'));
        }

        abort_unless($response->successful() && $response->json('status') === 1, 503, __('auth.unavailable'));
    }
}
