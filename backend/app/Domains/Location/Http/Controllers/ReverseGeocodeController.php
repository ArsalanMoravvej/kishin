<?php

namespace App\Domains\Location\Http\Controllers;

use App\Domains\Location\Actions\ReverseGeocodeAction;
use App\Domains\Location\Data\CoordinatesData;
use App\Domains\Location\Exceptions\MapUnavailable;
use App\Domains\Location\Http\Requests\ReverseGeocodeRequest;
use App\Domains\Location\Http\Resources\SuggestedAddressResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class ReverseGeocodeController extends ParentController
{
    public function __invoke(ReverseGeocodeRequest $request, ReverseGeocodeAction $action): JsonResponse
    {
        try {
            $address = $action->handle(CoordinatesData::from($request->validated()));
        } catch (MapUnavailable $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        return response()->json([
            'data' => $address === null ? null : new SuggestedAddressResource($address),
        ])->header('Cache-Control', 'private, no-store');
    }
}
