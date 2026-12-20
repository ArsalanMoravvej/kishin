<?php

namespace App\Models;

use App\Domains\Ship\Models\ParentModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'sort_order', 'is_published'])]
final class MenuCategory extends ParentModel
{
    /** @return HasMany<MenuProduct, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(MenuProduct::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
