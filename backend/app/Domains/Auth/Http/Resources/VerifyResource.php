<?php

namespace App\Domains\Auth\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\User;
use Illuminate\Http\Request;

/** @mixin User */
final class VerifyResource extends ParentResource
{
    /** @return array<string,int|string|bool|null> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'phone' => $this->phone,
            'authenticated' => true,
            'is_new_user' => $this->wasRecentlyCreated,
        ];
    }

    /** @return array{message:string} */
    public function with(Request $request): array
    {
        return ['message' => __('auth.signed_in')];
    }
}
