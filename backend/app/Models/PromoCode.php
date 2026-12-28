<?php

namespace App\Models;

use App\Domains\Cart\Enums\PromoDiscountType;
use App\Domains\Ship\Models\ParentModel;
use Carbon\CarbonInterface;
use Database\Factories\PromoCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property PromoDiscountType $discount_type
 * @property CarbonInterface|null $starts_at
 * @property CarbonInterface|null $ends_at
 */
#[Fillable(['code', 'discount_type', 'amount', 'applies_to_all', 'is_active', 'starts_at', 'ends_at', 'redemption_limit', 'customer_limit'])]
final class PromoCode extends ParentModel
{
    /** @use HasFactory<PromoCodeFactory> */
    use HasFactory;

    /** @return BelongsToMany<MenuCategory, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(MenuCategory::class, 'promo_code_categories');
    }

    /** @return BelongsToMany<MenuProduct, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(MenuProduct::class, 'promo_code_products');
    }

    /** @return BelongsToMany<MenuProductVariant, $this> */
    public function variants(): BelongsToMany
    {
        return $this->belongsToMany(MenuProductVariant::class, 'promo_code_variants');
    }

    /** @return Attribute<string, string> */
    protected function code(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => strtoupper(trim($value)));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'discount_type' => PromoDiscountType::class,
            'amount' => 'integer',
            'applies_to_all' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'redemption_limit' => 'integer',
            'customer_limit' => 'integer',
        ];
    }
}
