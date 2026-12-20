<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Data\VerifyData;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class VerifyAction extends ParentAction
{
    public function handle(VerifyData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()
                ->where('phone', $data->phone)
                ->whereNull('phone_verified_at')
                ->lockForUpdate()
                ->first();

            if (! $user?->verification_code_hash
                || ! $user->verification_code_expires_at?->isFuture()
                || ! Hash::check($data->code, $user->verification_code_hash)) {
                throw ValidationException::withMessages(['code' => __('auth.code_invalid')]);
            }

            $user->phone_verified_at = now();
            $user->verification_code_hash = null;
            $user->verification_code_sent_at = null;
            $user->verification_code_expires_at = null;
            $user->save();

            return $user;
        });
    }
}
