<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\CreateMenuProductAction;
use App\Domains\Menu\Data\CreateMenuProductData;
use App\Domains\Menu\Http\Requests\CreateMenuProductRequest;
use App\Domains\Menu\Http\Resources\MenuProductResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class CreateMenuProductController extends ParentController
{
    public function __invoke(CreateMenuProductRequest $request, CreateMenuProductAction $action, string $categorySlug): JsonResponse
    {
        $product = $action->handle($categorySlug, CreateMenuProductData::from($request->validated()));

        return (new MenuProductResource($product))
            ->additional(['data' => ['is_published' => $product->is_published]])
            ->response()
            ->setStatusCode(201);
    }
}
