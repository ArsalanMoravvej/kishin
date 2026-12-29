<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuCategory;
use App\Models\MenuProduct;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;

final class GetMenuAction extends ParentAction
{
    /** @return Collection<int, MenuCategory> */
    public function handle(Request $request): Collection
    {
        $productSortRequest = $request->duplicate(['sort' => $request->query('product_sort')]);
        $products = QueryBuilder::for(MenuProduct::class, $productSortRequest)
            ->allowedSorts('sort_order', 'name', 'price_toman')
            ->defaultSort('sort_order')
            ->with(['media', 'variants' => fn ($query) => $query->orderBy('id'), 'extras' => fn ($query) => $query->orderBy('id')])
            ->where('is_published', true)
            ->orderBy('id');

        $categories = QueryBuilder::for(MenuCategory::class, $request)
            ->allowedSorts('sort_order', 'name')
            ->defaultSort('sort_order')
            ->where('is_published', true)
            ->orderBy('id')
            ->get();

        $productsByCategory = $products->whereIn('menu_category_id', $categories->modelKeys())
            ->get()
            ->groupBy('menu_category_id');

        foreach ($categories as $category) {
            $category->setRelation('products', $productsByCategory->get($category->id, new Collection));
        }

        return $categories;
    }
}
