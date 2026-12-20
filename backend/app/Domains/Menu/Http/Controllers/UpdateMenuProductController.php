<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\UpdateMenuProductAction;
use App\Domains\Menu\Data\MenuProductData;
use App\Domains\Menu\Http\Requests\UpdateMenuProductRequest;
use App\Domains\Menu\Http\Resources\AdminMenuProductResource;
use App\Domains\Ship\Http\Controllers\ParentController;

final class UpdateMenuProductController extends ParentController
{
    public function __invoke(UpdateMenuProductRequest $request, UpdateMenuProductAction $action, string $productSlug): AdminMenuProductResource
    {
        return new AdminMenuProductResource($action->handle(
            $productSlug,
            $request->string('category_slug')->toString(),
            MenuProductData::from($request->safe()->except('category_slug')),
        ));
    }
}
