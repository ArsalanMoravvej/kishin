<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\Data\UpdateProfileData;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;

final class UpdateProfileAction extends ParentAction
{
    public function handle(User $user, UpdateProfileData $data): User
    {
        $customer = $user->customer()->updateOrCreate([], $data->toArray());

        return $user->setRelation('customer', $customer);
    }
}
