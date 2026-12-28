<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Ship\Actions\ParentAction;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SetDefaultAddressAction extends ParentAction
{
    public function handle(User $user, int $addressId): CustomerAddress
    {
        return DB::transaction(function () use ($user, $addressId): CustomerAddress {
            $customer = $user->customer()->lockForUpdate()->first();
            $address = $customer?->addresses()->lockForUpdate()->find($addressId);
            abort_if($address === null, 404, __('customer.address_missing'));

            if (! $address->is_default) {
                $customer->addresses()->where('is_default', true)->update(['is_default' => false]);
                $address->is_default = true;
                $address->save();
            }

            return $address;
        });
    }
}
