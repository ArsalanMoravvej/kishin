<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Data\VerifyData;
use App\Domains\Auth\Services\PhoneCodes;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class VerifyAction extends ParentAction
{
    public function __construct(private readonly PhoneCodes $codes) {}

    public function handle(VerifyData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()
                ->where('phone', $data->phone)
                ->whereNull('phone_verified_at')
                ->lockForUpdate()
                ->first();

            $user = $this->codes->consume($user, $data->code);
            $user->phone_verified_at = now();
            $user->save();

            return $user;
        });
    }
}
