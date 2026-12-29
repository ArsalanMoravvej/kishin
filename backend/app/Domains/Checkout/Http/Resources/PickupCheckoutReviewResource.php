<?php

namespace App\Domains\Checkout\Http\Resources;

use App\Domains\Cart\Http\Resources\CartResource;
use App\Domains\Customer\Http\Resources\ProfileResource;
use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

final class PickupCheckoutReviewResource extends ParentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return array_replace($this->resource, [
            'customer' => new ProfileResource($this->resource['customer']),
            'cart' => new CartResource($this->resource['cart']),
        ]);
    }
}
