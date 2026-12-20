<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Data\RegisterData;
use App\Domains\Auth\Notifications\RegistrationCode;
use App\Domains\Auth\Services\PhoneCodes;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RegisterAction extends ParentAction
{
    public function __construct(private readonly PhoneCodes $codes) {}

    public function handle(RegisterData $data): void
    {
        DB::transaction(function () use ($data): void {
            $user = User::query()->lockForUpdate()->firstOrCreate(['phone' => $data->phone]);

            if ($user->phone_verified_at !== null) {
                return;
            }

            $code = $this->codes->issue($user);
            $notification = new RegistrationCode($code, PhoneCodes::EXPIRES_IN);
            DB::afterCommit(fn () => $this->codes->deliver($user, $notification));
        });
    }
}
