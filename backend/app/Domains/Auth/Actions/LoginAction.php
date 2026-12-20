<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Data\LoginData;
use App\Domains\Auth\Notifications\LoginCode;
use App\Domains\Auth\Services\PhoneCodes;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class LoginAction extends ParentAction
{
    public function __construct(private readonly PhoneCodes $codes) {}

    public function handle(LoginData $data): ?User
    {
        return DB::transaction(function () use ($data): ?User {
            $user = User::query()
                ->where('phone', $data->phone)
                ->whereNotNull('phone_verified_at')
                ->lockForUpdate()
                ->first();

            if ($data->code !== null) {
                return $this->codes->consume($user, $data->code);
            }

            if ($user !== null) {
                $code = $this->codes->issue($user);
                $notification = new LoginCode($code, PhoneCodes::EXPIRES_IN);
                DB::afterCommit(fn () => $this->codes->deliver($user, $notification));
            }

            return null;
        });
    }
}
