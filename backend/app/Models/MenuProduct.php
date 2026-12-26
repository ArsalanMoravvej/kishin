<?php

namespace App\Models;

use App\Domains\Ship\Models\ParentModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

#[Fillable(['name', 'slug', 'description', 'image_url', 'price_toman', 'sort_order', 'is_published', 'is_available'])]
final class MenuProduct extends ParentModel implements HasMedia
{
    use InteractsWithMedia;

    public const PHOTO_COLLECTION = 'food-images';

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::PHOTO_COLLECTION)
            ->useDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_toman' => 'integer',
            'is_published' => 'boolean',
            'is_available' => 'boolean',
        ];
    }
}
