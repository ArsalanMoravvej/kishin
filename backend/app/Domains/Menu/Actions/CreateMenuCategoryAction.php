<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Data\CreateMenuCategoryData;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuCategory;

final class CreateMenuCategoryAction extends ParentAction
{
    public function handle(CreateMenuCategoryData $data): MenuCategory
    {
        return MenuCategory::query()->firstOrCreate(
            ['slug' => 'category-'.hash('sha256', $data->name)],
            [
                'name' => $data->name,
                'sort_order' => (int) MenuCategory::query()->max('sort_order') + 1,
                'is_published' => true,
            ],
        )->load('products');
    }
}
