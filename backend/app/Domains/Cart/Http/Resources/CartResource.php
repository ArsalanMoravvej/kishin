<?php

namespace App\Domains\Cart\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

final class CartResource extends ParentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [...$this->resource, 'items' => CartItemResource::collection($this->resource['items'])];
    }
}
