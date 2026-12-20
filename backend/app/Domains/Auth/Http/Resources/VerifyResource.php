<?php

namespace App\Domains\Auth\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\User;
use Illuminate\Http\Request;

/** @mixin User */
final class VerifyResource extends ParentResource
{
    public function toArray(Request $request): array
    {
        return [
            'phone' => $this->phone,
            'verified' => $this->phone_verified_at !== null,
        ];
    }

    public function with(Request $request): array
    {
        return ['message' => __('auth.phone_verified')];
    }
}
