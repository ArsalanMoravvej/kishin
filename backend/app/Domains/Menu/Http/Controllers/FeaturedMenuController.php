<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\GetFeaturedMenuAction;
use App\Domains\Menu\Http\Resources\MenuProductCollection;
use App\Domains\Ship\Http\Controllers\ParentController;

final class FeaturedMenuController extends ParentController
{
    public function __invoke(GetFeaturedMenuAction $action): MenuProductCollection
    {
        return new MenuProductCollection($action->handle());
    }
}
