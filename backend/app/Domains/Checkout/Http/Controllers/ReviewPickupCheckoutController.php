<?php

namespace App\Domains\Checkout\Http\Controllers;

use App\Domains\Cart\Data\CartData;
use App\Domains\Checkout\Actions\ReviewPickupCheckoutAction;
use App\Domains\Checkout\Http\Requests\ReviewPickupCheckoutRequest;
use App\Domains\Checkout\Http\Resources\PickupCheckoutReviewResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class ReviewPickupCheckoutController extends ParentController
{
    public function __invoke(ReviewPickupCheckoutRequest $request, ReviewPickupCheckoutAction $action): JsonResponse
    {
        $review = $action->handle(
            $request->verifiedCustomer(),
            CartData::from($request->safe()->only(['items', 'promo_code'])),
            $request->validated('accepted_total_toman'),
        );

        return (new PickupCheckoutReviewResource($review))
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
