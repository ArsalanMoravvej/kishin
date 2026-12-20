<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\CreateMenuProductAction;
use App\Domains\Menu\Data\MenuProductData;
use App\Domains\Menu\Http\Requests\CreateMenuProductRequest;
use App\Domains\Menu\Http\Resources\AdminMenuProductResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class CreateMenuProductController extends ParentController
{
    public function __invoke(CreateMenuProductRequest $request, CreateMenuProductAction $action, string $categorySlug): JsonResponse
    {
        $product = $action->handle($categorySlug, MenuProductData::from($request->validated()));

        return (new AdminMenuProductResource($product))
            ->response()
            ->setStatusCode(201);
    }
}
