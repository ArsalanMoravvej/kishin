<?php

namespace App\Domains\Location\Http\Controllers;

use App\Domains\Location\Actions\GeocodeAction;
use App\Domains\Location\Exceptions\MapUnavailable;
use App\Domains\Location\Http\Requests\GeocodeRequest;
use App\Domains\Location\Http\Resources\CoordinatesResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class GeocodeController extends ParentController
{
    public function __invoke(GeocodeRequest $request, GeocodeAction $action): JsonResponse
    {
        try {
            $coordinates = $action->handle($request->validated('address'));
        } catch (MapUnavailable $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        return response()->json([
            'data' => $coordinates === null ? null : new CoordinatesResource($coordinates),
        ])->header('Cache-Control', 'private, no-store');
    }
}
