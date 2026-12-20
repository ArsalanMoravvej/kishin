<?php

namespace App\Domains\Auth\Services;

use App\Domains\Auth\Notifications\PhoneVerificationCode;
use App\Models\PhoneVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

final class PhoneCodes
{
    public const int EXPIRES_IN = 120;

    public const int RESEND_AFTER = 60;

    public function issue(string $phone): void
    {
        $code = (string) random_int(100000, 999999);
        $now = now();
        $values = [
            'code_hash' => Hash::make($code),
            'sent_at' => $now,
            'expires_at' => $now->copy()->addSeconds(self::EXPIRES_IN),
        ];

        DB::transaction(function () use ($phone, $values, $code): void {
            $verification = PhoneVerification::query()->lockForUpdate()->firstOrCreate(['phone' => $phone], $values);

            if (! $verification->wasRecentlyCreated) {
                if ($verification->sent_at->gt(now()->subSeconds(self::RESEND_AFTER))) {
                    abort(429, __('auth.too_many_requests'));
                }
                $verification->update($values);
            }

            DB::afterCommit(fn () => $this->deliver($verification, $code));
        });
    }

    private function deliver(PhoneVerification $verification, string $code): void
    {
        try {
            $verification->notify(new PhoneVerificationCode($code, self::EXPIRES_IN));
        } catch (Throwable $exception) {
            // A delayed failure must not invalidate a newer code.
            PhoneVerification::query()->whereKey($verification->phone)
                ->where('code_hash', $verification->code_hash)->delete();

            throw $exception;
        }
    }

    public function consume(string $phone, string $code): void
    {
        $verification = PhoneVerification::query()->lockForUpdate()->find($phone);

        if (! $verification || ! $verification->expires_at->isFuture()
            || ! Hash::check($code, $verification->code_hash)) {
            throw ValidationException::withMessages(['code' => __('auth.code_invalid')]);
        }

        $verification->delete();
    }
}
