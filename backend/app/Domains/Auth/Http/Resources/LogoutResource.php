<?php

namespace App\Domains\Auth\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

final class LogoutResource extends ParentResource
{
    /** @return array{authenticated: bool} */
    public function toArray(Request $request): array
    {
        return ['authenticated' => $this->resource];
    }

    /** @return array{message: string} */
    public function with(Request $request): array
    {
        return ['message' => __('auth.signed_out')];
    }
}
