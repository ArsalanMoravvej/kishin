<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\UploadMenuProductPhotosAction;
use App\Domains\Menu\Data\UploadMenuProductPhotosData;
use App\Domains\Menu\Http\Requests\UploadMenuProductPhotosRequest;
use App\Domains\Menu\Http\Resources\AdminMenuProductResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class UploadMenuProductPhotosController extends ParentController
{
    public function __invoke(UploadMenuProductPhotosRequest $request, UploadMenuProductPhotosAction $action, string $productSlug): JsonResponse
    {
        $product = $action->handle($productSlug, UploadMenuProductPhotosData::from($request->validated()));

        return (new AdminMenuProductResource($product))->response()->setStatusCode(201);
    }
}
