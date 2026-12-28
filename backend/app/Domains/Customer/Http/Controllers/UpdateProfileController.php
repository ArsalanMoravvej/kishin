<?php

namespace App\Domains\Customer\Http\Controllers;

use App\Domains\Customer\Actions\UpdateProfileAction;
use App\Domains\Customer\Data\UpdateProfileData;
use App\Domains\Customer\Http\Requests\UpdateProfileRequest;
use App\Domains\Customer\Http\Resources\ProfileResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class UpdateProfileController extends ParentController
{
    public function __invoke(UpdateProfileRequest $request, UpdateProfileAction $action): JsonResponse
    {
        $user = $action->handle($request->user(), UpdateProfileData::from($request->validated()));

        return (new ProfileResource($user))
            ->additional(['message' => __('customer.profile_saved')])
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
