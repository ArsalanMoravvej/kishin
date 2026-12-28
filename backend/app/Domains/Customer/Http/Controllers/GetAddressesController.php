<?php

namespace App\Domains\Customer\Http\Controllers;

use App\Domains\Customer\Actions\GetAddressesAction;
use App\Domains\Customer\Http\Resources\AddressCollection;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetAddressesController extends ParentController
{
    public function __invoke(Request $request, GetAddressesAction $action): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401, __('auth.unauthenticated'));

        return (new AddressCollection($action->handle($user)))
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
