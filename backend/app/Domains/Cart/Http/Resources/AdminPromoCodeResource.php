<?php

namespace App\Domains\Cart\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\PromoCode;
use Illuminate\Http\Request;

/** @mixin PromoCode */
final class AdminPromoCodeResource extends ParentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'discount_type' => $this->discount_type->value,
            'amount' => $this->amount,
            'applies_to_all' => $this->applies_to_all,
            'is_active' => $this->is_active,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'redemption_limit' => $this->redemption_limit,
            'customer_limit' => $this->customer_limit,
            'category_ids' => $this->categories->modelKeys(),
            'product_ids' => $this->products->modelKeys(),
            'variant_ids' => $this->variants->modelKeys(),
        ];
    }
}
