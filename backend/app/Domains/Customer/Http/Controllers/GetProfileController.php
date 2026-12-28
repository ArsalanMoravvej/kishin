<?php

namespace App\Domains\Customer\Http\Controllers;

use App\Domains\Customer\Actions\GetProfileAction;
use App\Domains\Customer\Http\Resources\ProfileResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetProfileController extends ParentController
{
    public function __invoke(Request $request, GetProfileAction $action): JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 401, __('auth.unauthenticated'));

        return (new ProfileResource($action->handle($user)))
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
