<?php

namespace App\Domains\Customer\Http\Controllers;

use App\Domains\Customer\Actions\UpdateAddressAction;
use App\Domains\Customer\Data\AddressData;
use App\Domains\Customer\Http\Requests\UpdateAddressRequest;
use App\Domains\Customer\Http\Resources\AddressResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class UpdateAddressController extends ParentController
{
    public function __invoke(UpdateAddressRequest $request, UpdateAddressAction $action, int $address): JsonResponse
    {
        $updated = $action->handle($request->user(), $address, AddressData::from($request->validated()));

        return (new AddressResource($updated))
            ->additional(['message' => __('customer.address_updated')])
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
