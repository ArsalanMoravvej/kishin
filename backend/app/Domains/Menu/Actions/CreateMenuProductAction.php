<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Data\CreateMenuProductData;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuCategory;
use App\Models\MenuProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateMenuProductAction extends ParentAction
{
    public function handle(string $categorySlug, CreateMenuProductData $data): MenuProduct
    {
        return DB::transaction(function () use ($categorySlug, $data): MenuProduct {
            $category = MenuCategory::query()->where('slug', $categorySlug)->lockForUpdate()->first();
            abort_if($category === null, 404, __('menu.category_missing'));

            return $category->products()->create([
                'slug' => strtolower((string) Str::ulid()),
                'name' => $data->name,
                'description' => $data->description,
                'price_toman' => $data->price_toman,
                'image_url' => $data->image_url,
                'is_published' => $data->is_published,
                'is_available' => $data->is_available,
                'sort_order' => (int) $category->products()->max('sort_order') + 1,
            ]);
        });
    }
}
