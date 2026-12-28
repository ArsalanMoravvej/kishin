<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Customer\Data\AddressData;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateAddressAction extends ParentAction
{
    public function handle(User $user, AddressData $data): CustomerAddress
    {
        return DB::transaction(function () use ($user, $data): CustomerAddress {
            $customer = $user->customer()->lockForUpdate()->first();
            if (! $customer || blank($customer->first_name) || blank($customer->last_name)) {
                throw ValidationException::withMessages(['profile' => __('customer.profile_required')]);
            }

            if ($data->is_default) {
                $customer->addresses()->where('is_default', true)->update(['is_default' => false]);
            }

            $address = $customer->addresses()->make(Arr::except($data->toArray(), ['is_default']));
            $address->is_default = $data->is_default || ! $customer->addresses()->where('is_default', true)->exists();
            $address->save();

            return $address;
        });
    }
}
