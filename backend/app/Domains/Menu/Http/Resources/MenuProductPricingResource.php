<?php

namespace App\Domains\Menu\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\MenuProduct;
use Illuminate\Http\Request;

/** @mixin MenuProduct */
final class MenuProductPricingResource extends ParentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'sale_type' => $this->sale_type?->value,
            'sale_amount' => $this->sale_amount,
            'variants' => MenuPricingOptionResource::collection($this->variants->sortBy('id')->values()),
            'extras' => MenuPricingOptionResource::collection($this->extras->sortBy('id')->values()),
        ];
    }
}
