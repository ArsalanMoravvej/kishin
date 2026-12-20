<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\GetMenuAction;
use App\Domains\Menu\Http\Resources\MenuCategoryCollection;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\Exceptions\InvalidSortQuery;

final class MenuController extends ParentController
{
    public function __invoke(Request $request, GetMenuAction $action): MenuCategoryCollection
    {
        try {
            return new MenuCategoryCollection($action->handle($request));
        } catch (InvalidSortQuery) {
            abort(400, __('menu.invalid_sort'));
        }
    }
}
