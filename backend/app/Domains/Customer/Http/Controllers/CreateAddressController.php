<?php

namespace App\Domains\Customer\Http\Controllers;

use App\Domains\Customer\Actions\CreateAddressAction;
use App\Domains\Customer\Data\AddressData;
use App\Domains\Customer\Http\Requests\CreateAddressRequest;
use App\Domains\Customer\Http\Resources\AddressResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class CreateAddressController extends ParentController
{
    public function __invoke(CreateAddressRequest $request, CreateAddressAction $action): JsonResponse
    {
        $address = $action->handle($request->user(), AddressData::from($request->validated()));

        return (new AddressResource($address))
            ->additional(['message' => __('customer.address_created')])
            ->response()
            ->setStatusCode(201)
            ->header('Cache-Control', 'private, no-store');
    }
}
