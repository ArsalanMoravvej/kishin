<?php

namespace App\Models;

use App\Domains\Menu\Enums\MenuSaleType;
use App\Domains\Ship\Models\ParentModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/** @property MenuSaleType|null $sale_type */
#[Fillable(['name', 'slug', 'description', 'image_url', 'price_toman', 'sale_type', 'sale_amount', 'sort_order', 'is_published', 'is_available'])]
final class MenuProduct extends ParentModel implements HasMedia
{
    use InteractsWithMedia;

    public const PHOTO_COLLECTION = 'food-images';

    /** @return HasMany<MenuProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(MenuProductVariant::class);
    }

    /** @return HasMany<MenuProductExtra, $this> */
    public function extras(): HasMany
    {
        return $this->hasMany(MenuProductExtra::class);
    }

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
            'sale_type' => MenuSaleType::class,
            'sale_amount' => 'integer',
            'is_published' => 'boolean',
            'is_available' => 'boolean',
        ];
    }
}
