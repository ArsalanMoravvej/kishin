<?php

namespace App\Domains\Auth\Services;

use App\Domains\Auth\Notifications\ParentPhoneCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Throwable;

final class PhoneCodes
{
    public const int EXPIRES_IN = 120;

    public const int RESEND_AFTER = 60;

    public function issue(User $user): string
    {
        if ($user->verification_code_sent_at?->gt(now()->subSeconds(self::RESEND_AFTER))) {
            abort(429, __('auth.too_many_requests'));
        }

        $code = (string) random_int(100000, 999999);
        $user->verification_code_hash = Hash::make($code);
        $sentAt = now();
        $user->verification_code_sent_at = $sentAt;
        $user->verification_code_expires_at = $sentAt->copy()->addSeconds(self::EXPIRES_IN);
        $user->save();

        return $code;
    }

    public function deliver(User $user, ParentPhoneCode $notification): void
    {
        try {
            $user->notify($notification);
        } catch (Throwable $exception) {
            $user->discardVerificationCode();

            throw $exception;
        }
    }

    public function consume(?User $user, string $code): User
    {
        if (! $user?->verification_code_hash
            || ! $user->verification_code_expires_at?->isFuture()
            || ! Hash::check($code, $user->verification_code_hash)) {
            throw ValidationException::withMessages(['code' => __('auth.code_invalid')]);
        }

        $user->verification_code_hash = null;
        $user->verification_code_sent_at = null;
        $user->verification_code_expires_at = null;
        $user->save();

        return $user;
    }
}
