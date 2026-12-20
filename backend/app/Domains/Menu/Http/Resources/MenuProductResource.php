<?php

namespace App\Domains\Menu\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\MenuProduct;
use Illuminate\Http\Request;

/** @mixin MenuProduct */
final class MenuProductResource extends ParentResource
{
    /** @return array{slug: string, name: string, description: string, image_url: string|null, price_toman: int, is_available: bool} */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'price_toman' => $this->price_toman,
            'is_available' => $this->is_available,
        ];
    }
}
