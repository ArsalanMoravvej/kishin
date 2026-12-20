<?php

namespace App\Domains\Auth\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\User;
use Illuminate\Http\Request;

/** @mixin User */
final class MeResource extends ParentResource
{
    /** @return array{id: int, phone: string|null, verified: bool} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'phone' => $this->phone,
            'verified' => $this->phone_verified_at !== null,
        ];
    }
}
