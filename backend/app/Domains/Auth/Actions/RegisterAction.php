<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Data\RegisterData;
use App\Domains\Auth\Notifications\RegistrationCode;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

final class RegisterAction extends ParentAction
{
    public const int EXPIRES_IN = 120;

    public const int RESEND_AFTER = 60;

    public function handle(RegisterData $data): void
    {
        $code = (string) random_int(100000, 999999);
        $user = $this->prepareRegistration($data->phone, $code);

        if ($user === null) {
            return;
        }

        try {
            $user->notify(new RegistrationCode($code, self::EXPIRES_IN));
        } catch (Throwable $exception) {
            $user->discardVerificationCode();

            throw $exception;
        }
    }

    private function prepareRegistration(string $phone, string $code): ?User
    {
        return DB::transaction(function () use ($phone, $code): ?User {
            $user = User::query()->lockForUpdate()->firstOrCreate(['phone' => $phone]);

            if ($user->phone_verified_at !== null) {
                return null;
            }

            if ($user->verification_code_sent_at?->gt(now()->subSeconds(self::RESEND_AFTER))) {
                abort(429, __('auth.too_many_requests'));
            }

            $user->verification_code_hash = Hash::make($code);
            $sentAt = now();
            $user->verification_code_sent_at = $sentAt;
            $user->verification_code_expires_at = $sentAt->copy()->addSeconds(self::EXPIRES_IN);
            $user->save();

            return $user;
        });
    }
}
