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
            ->where('customer_id', $user->customer()->select('id'))
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();
    }
}
