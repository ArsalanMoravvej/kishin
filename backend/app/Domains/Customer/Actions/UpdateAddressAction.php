<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\Data\AddressData;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

final class UpdateAddressAction extends ParentAction
{
    public function handle(User $user, int $addressId, AddressData $data): CustomerAddress
    {
        return DB::transaction(function () use ($user, $addressId, $data): CustomerAddress {
            $customer = $user->customer()->lockForUpdate()->first();
            abort_if($customer === null, 404, __('customer.address_missing'));

            $address = $customer->addresses()->lockForUpdate()->find($addressId);
            abort_if($address === null, 404, __('customer.address_missing'));

            if ($data->is_default && ! $address->is_default) {
                $customer->addresses()->where('is_default', true)->update(['is_default' => false]);
                $address->is_default = true;
            }

            $address->fill(Arr::except($data->toArray(), ['is_default']))->save();

            return $address;
        });
    }
}
