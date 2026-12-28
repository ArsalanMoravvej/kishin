<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Ship\Actions\ParentAction;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final class GetAddressesAction extends ParentAction
{
    /** @return Collection<int, CustomerAddress> */
    public function handle(User $user): Collection
    {
        return CustomerAddress::query()
            ->whereRelation('customer', 'user_id', $user->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();
    }
}
