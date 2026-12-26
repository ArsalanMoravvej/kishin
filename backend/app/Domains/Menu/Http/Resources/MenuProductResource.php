<?php

namespace App\Domains\Menu\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\MenuProduct;
use Illuminate\Http\Request;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** @mixin MenuProduct */
final class MenuProductResource extends ParentResource
{
    /** @return array{slug: string, name: string, description: string, image_url: string|null, image_urls: list<string>, price_toman: int, is_available: bool} */
    public function toArray(Request $request): array
    {
        $photos = $this->getMedia(MenuProduct::PHOTO_COLLECTION)
            ->map(fn (Media $media): string => $media->getUrl())->all();
        $photos = array_values($photos);

        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'image_url' => $photos[0] ?? $this->image_url,
            'image_urls' => $photos ?: ($this->image_url === null ? [] : [$this->image_url]),
            'price_toman' => $this->price_toman,
            'is_available' => $this->is_available,
        ];
    }
}
