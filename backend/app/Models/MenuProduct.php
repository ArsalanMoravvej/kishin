<?php

namespace App\Models;

use App\Domains\Ship\Models\ParentModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'slug', 'description', 'image_url', 'price_toman', 'sort_order', 'is_published', 'is_available'])]
final class MenuProduct extends ParentModel
{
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
