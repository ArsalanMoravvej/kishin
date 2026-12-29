<?php

namespace App\Domains\Menu\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\MenuProduct;
use Illuminate\Http\Request;

/** @mixin MenuProduct */
final class AdminMenuProductResource extends ParentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return (new MenuProductResource($this->resource))->toArray($request)
            + [
                'id' => $this->id,
                'is_published' => $this->is_published,
                'legacy_image_url' => $this->image_url,
                'pricing' => $this->when(
                    $this->resource->relationLoaded('variants') && $this->resource->relationLoaded('extras'),
                    fn () => new MenuProductPricingResource($this->resource),
                ),
            ];
    }
}
