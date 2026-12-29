<?php

namespace App\Domains\Menu\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\MenuProduct;
use App\Models\MenuProductExtra;
use App\Models\MenuProductVariant;
use Illuminate\Http\Request;

/** @mixin MenuProduct */
final class OrderableMenuProductResource extends ParentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return (new MenuProductResource($this->resource))->toArray($request) + [
            'ordering' => [
                'base_sale_price_toman' => $this->variants->isEmpty() ? $this->salePrice($this->resource) : null,
                'variants' => $this->variants->map(fn (MenuProductVariant $variant) => [
                    'id' => $variant->id,
                    'name' => $variant->name,
                    'price_toman' => $variant->price_toman,
                    'sale_price_toman' => $this->salePrice($variant),
                    'is_available' => $variant->is_available,
                ])->all(),
                'extras' => $this->extras->map(fn (MenuProductExtra $extra) => [
                    'id' => $extra->id,
                    'name' => $extra->name,
                    'price_toman' => $extra->price_toman,
                    'is_available' => $extra->is_available,
                ])->all(),
            ],
        ];
    }

    private function salePrice(MenuProduct|MenuProductVariant $item): ?int
    {
        $discount = $item->sale_type?->discountFor($item->price_toman, $item->sale_amount) ?? 0;

        return $discount > 0 ? $item->price_toman - $discount : null;
    }
}
