<?php

namespace App\Domains\Customer\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\User;
use Illuminate\Http\Request;

/** @mixin User */
final class ProfileResource extends ParentResource
{
    /** @return array{first_name: string|null, last_name: string|null, phone: string|null, is_complete: bool} */
    public function toArray(Request $request): array
    {
        $customer = $this->customer;

        return [
            'first_name' => $customer?->first_name,
            'last_name' => $customer?->last_name,
            'phone' => $this->phone,
            'is_complete' => filled($customer?->first_name) && filled($customer?->last_name),
        ];
    }
}
