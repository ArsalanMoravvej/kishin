<?php

namespace App\Models;

use App\Domains\Menu\Enums\MenuSaleType;
use App\Domains\Ship\Models\ParentModel;
use Database\Factories\MenuProductVariantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property MenuSaleType|null $sale_type */
#[Fillable(['name', 'price_toman', 'is_available', 'sale_type', 'sale_amount'])]
final class MenuProductVariant extends ParentModel
{
    /** @use HasFactory<MenuProductVariantFactory> */
    use HasFactory;

    /** @return BelongsTo<MenuProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(MenuProduct::class, 'menu_product_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_toman' => 'integer',
            'sale_type' => MenuSaleType::class,
            'sale_amount' => 'integer',
            'is_available' => 'boolean',
        ];
    }
}
