<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\CreateMenuCategoryAction;
use App\Domains\Menu\Data\CreateMenuCategoryData;
use App\Domains\Menu\Http\Requests\CreateMenuCategoryRequest;
use App\Domains\Menu\Http\Resources\AdminMenuCategoryResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class CreateMenuCategoryController extends ParentController
{
    public function __invoke(CreateMenuCategoryRequest $request, CreateMenuCategoryAction $action): JsonResponse
    {
        $category = $action->handle(CreateMenuCategoryData::from($request->validated()));

        return (new AdminMenuCategoryResource($category))->response()
            ->setStatusCode($category->wasRecentlyCreated ? 201 : 200);
    }
}
