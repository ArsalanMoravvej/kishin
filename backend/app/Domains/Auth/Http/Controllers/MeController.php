<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\MeAction;
use App\Domains\Auth\Http\Resources\MeResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class MeController extends ParentController
{
    public function __invoke(MeAction $action): JsonResponse
    {
        $user = $action->handle();

        abort_if($user === null, 401, __('auth.unauthenticated'));

        return (new MeResource($user))
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
