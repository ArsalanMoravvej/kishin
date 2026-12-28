<?php

namespace App\Domains\Menu\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\MenuProductExtra;
use App\Models\MenuProductVariant;
use Illuminate\Http\Request;

/** @mixin MenuProductVariant|MenuProductExtra */
final class MenuPricingOptionResource extends ParentResource
{
    /** @return array<string, int|string|bool|null> */
    public function toArray(Request $request): array
    {
        $option = [
            'id' => $this->id,
            'name' => $this->name,
            'price_toman' => $this->price_toman,
            'is_available' => $this->is_available,
        ];

        if ($this->resource instanceof MenuProductVariant) {
            $option['sale_type'] = $this->resource->sale_type?->value;
            $option['sale_amount'] = $this->resource->sale_amount;
        }

        return $option;
    }
}
