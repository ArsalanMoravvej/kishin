<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuProduct;
use Illuminate\Database\Eloquent\Collection;
use Spatie\QueryBuilder\QueryBuilder;

final class GetFeaturedMenuAction extends ParentAction
{
    /** @return Collection<int, MenuProduct> */
    public function handle(): Collection
    {
        return QueryBuilder::for(MenuProduct::class)
            ->with('media')
            ->join('menu_featured_products', 'menu_featured_products.menu_product_id', '=', 'menu_products.id')
            ->join('menu_categories', 'menu_categories.id', '=', 'menu_products.menu_category_id')
            ->where('menu_categories.is_published', true)
            ->where('menu_products.is_published', true)
            ->where('menu_products.is_available', true)
            ->orderBy('menu_featured_products.position')
            ->limit(4)
            ->get(['menu_products.*']);
    }
}
