<?php

namespace App\Models;

use App\Domains\Ship\Models\ParentModel;
use Database\Factories\MenuProductExtraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['name', 'price_toman', 'is_available'])]
final class MenuProductExtra extends ParentModel
{
    /** @use HasFactory<MenuProductExtraFactory> */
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
            'is_available' => 'boolean',
        ];
    }
}
