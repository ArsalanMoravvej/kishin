<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Data\MenuProductData;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuCategory;
use App\Models\MenuProduct;
use Illuminate\Support\Facades\DB;

final class UpdateMenuProductAction extends ParentAction
{
    public function handle(string $productSlug, string $categorySlug, MenuProductData $data): MenuProduct
    {
        return DB::transaction(function () use ($productSlug, $categorySlug, $data): MenuProduct {
            $category = MenuCategory::query()->where('slug', $categorySlug)->lockForUpdate()->first();
            abort_if($category === null, 404, __('menu.category_missing'));

            $product = MenuProduct::query()->where('slug', $productSlug)->lockForUpdate()->first();
            abort_if($product === null, 404, __('menu.product_missing'));

            if ($product->menu_category_id !== $category->id) {
                $product->menu_category_id = $category->id;
                $product->sort_order = max(1, (int) $category->products()->max('sort_order') + 1);
            }

            $product->fill($data->toArray())->save();

            return $product;
        }, attempts: 3);
    }
}
