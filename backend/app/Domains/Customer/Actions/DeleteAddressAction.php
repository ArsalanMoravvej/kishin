<?php

namespace App\Domains\Customer\Actions;

use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteAddressAction extends ParentAction
{
    public function handle(User $user, int $addressId): void
    {
        DB::transaction(function () use ($user, $addressId): void {
            $customer = $user->customer()->lockForUpdate()->first();
            abort_if($customer === null, 404, __('customer.address_missing'));

            $address = $customer->addresses()->lockForUpdate()->find($addressId);
            abort_if($address === null, 404, __('customer.address_missing'));

            $address->delete();

            if ($address->is_default) {
                $replacement = $customer->addresses()->latest()->orderByDesc('id')->lockForUpdate()->first();
                if ($replacement !== null) {
                    $replacement->is_default = true;
                    $replacement->save();
                }
            }
        });
    }
}
