<?php

namespace App\Domains\Menu\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\MenuCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** @mixin MenuCategory */
final class AdminMenuCategoryResource extends ParentResource
{
    /** @return array{id: int, slug: string, name: string, is_published: bool, products: AnonymousResourceCollection} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'is_published' => $this->is_published,
            'products' => AdminMenuProductResource::collection($this->products),
        ];
    }
}
