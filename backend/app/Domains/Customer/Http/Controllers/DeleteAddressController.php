<?php

namespace App\Domains\Customer\Http\Controllers;

use App\Domains\Customer\Actions\DeleteAddressAction;
use App\Domains\Customer\Http\Resources\DeleteAddressResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteAddressController extends ParentController
{
    public function __invoke(Request $request, DeleteAddressAction $action, int $address): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401, __('auth.unauthenticated'));

        $action->handle($user, $address);

        return (new DeleteAddressResource($address))
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
