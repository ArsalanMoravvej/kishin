<?php

namespace App\Domains\Menu\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\MenuCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** @mixin MenuCategory */
final class MenuCategoryResource extends ParentResource
{
    /** @return array{slug: string, name: string, products: AnonymousResourceCollection} */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'products' => OrderableMenuProductResource::collection($this->products),
        ];
    }
}
