<?php

namespace App\Domains\Customer\Http\Controllers;

use App\Domains\Customer\Actions\SetDefaultAddressAction;
use App\Domains\Customer\Http\Resources\AddressResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SetDefaultAddressController extends ParentController
{
    public function __invoke(Request $request, SetDefaultAddressAction $action, int $address): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401, __('auth.unauthenticated'));

        return (new AddressResource($action->handle($user, $address)))
            ->additional(['message' => __('customer.default_address_set')])
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
