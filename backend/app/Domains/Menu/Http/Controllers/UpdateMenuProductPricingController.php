<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\UpdateMenuProductPricingAction;
use App\Domains\Menu\Data\MenuPricingData;
use App\Domains\Menu\Http\Requests\UpdateMenuProductPricingRequest;
use App\Domains\Menu\Http\Resources\MenuProductPricingResource;
use App\Domains\Ship\Http\Controllers\ParentController;

final class UpdateMenuProductPricingController extends ParentController
{
    public function __invoke(UpdateMenuProductPricingRequest $request, UpdateMenuProductPricingAction $action, string $productSlug): MenuProductPricingResource
    {
        return new MenuProductPricingResource($action->handle($productSlug, MenuPricingData::from($request->validated())));
    }
}
