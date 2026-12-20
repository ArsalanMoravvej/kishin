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
            $this->codes->consume($data->phone, $data->code);

            $user = User::query()->firstOrNew(['phone' => $data->phone]);
            if ($user->phone_verified_at === null) {
                $user->phone_verified_at = now();
                $user->save();
            }

            return $user;
        });
    }
}
