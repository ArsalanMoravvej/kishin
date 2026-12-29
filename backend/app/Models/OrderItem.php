<?php

namespace App\Models;

use App\Domains\Ship\Models\ParentModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'slug', 'name', 'variant_id', 'variant_name', 'quantity', 'extras',
    'unit_price_toman', 'extras_price_toman', 'sale_discount_toman', 'total_price_toman',
])]
final class OrderItem extends ParentModel
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'variant_id' => 'integer',
            'quantity' => 'integer',
            'extras' => 'array',
            'unit_price_toman' => 'integer',
            'extras_price_toman' => 'integer',
            'sale_discount_toman' => 'integer',
            'total_price_toman' => 'integer',
        ];
    }
}
