<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;

final class GetProfileAction extends ParentAction
{
    public function handle(User $user): User
    {
        return $user->loadMissing('customer');
    }
}
