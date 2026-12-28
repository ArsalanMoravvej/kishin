<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuCategory;
use Illuminate\Database\Eloquent\Collection;
use Spatie\QueryBuilder\QueryBuilder;

final class GetAdminMenuAction extends ParentAction
{
    /** @return Collection<int, MenuCategory> */
    public function handle(): Collection
    {
        return QueryBuilder::for(MenuCategory::class)
            ->with(['products' => fn ($products) => $products->with(['media', 'variants', 'extras'])->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
