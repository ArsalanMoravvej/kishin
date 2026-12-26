<?php

namespace App\Domains\Menu\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\MenuProduct;
use Illuminate\Http\Request;

/** @mixin MenuProduct */
final class AdminMenuProductResource extends ParentResource
{
    /** @return array{slug: string, name: string, description: string, image_url: string|null, image_urls: list<string>, legacy_image_url: string|null, price_toman: int, is_available: bool, is_published: bool} */
    public function toArray(Request $request): array
    {
        return (new MenuProductResource($this->resource))->toArray($request)
            + ['is_published' => $this->is_published, 'legacy_image_url' => $this->image_url];
    }
}
