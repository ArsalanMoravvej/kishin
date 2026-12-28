<?php

namespace App\Domains\Cart\Http\Resources;

use App\Domains\Cart\Actions\ValidateCartAction;
use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

/** @phpstan-import-type CartLine from ValidateCartAction */
final class CartItemResource extends ParentResource
{
    /** @return CartLine */
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
