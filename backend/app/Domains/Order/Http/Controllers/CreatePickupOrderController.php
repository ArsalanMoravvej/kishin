<?php

namespace App\Domains\Order\Http\Controllers;

use App\Domains\Cart\Data\CartData;
use App\Domains\Checkout\Http\Resources\PickupCheckoutReviewResource;
use App\Domains\Order\Actions\CreatePickupOrderAction;
use App\Domains\Order\Data\CreatePickupOrderData;
use App\Domains\Order\Http\Requests\CreatePickupOrderRequest;
use App\Domains\Order\Http\Resources\OrderResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class CreatePickupOrderController extends ParentController
{
    public function __invoke(CreatePickupOrderRequest $request, CreatePickupOrderAction $action): JsonResponse
    {
        $result = $action->handle($request->verifiedCustomer(), new CreatePickupOrderData(
            CartData::from($request->safe()->only(['items', 'promo_code'])),
            $request->validated('accepted_total_toman'),
            $request->validated('idempotency_key'),
        ));

        if (isset($result['review'])) {
            return (new PickupCheckoutReviewResource($result['review']))
                ->additional(['message' => __('order.review_required')])
                ->response()
                ->setStatusCode(409)
                ->header('Cache-Control', 'private, no-store');
        }

        return (new OrderResource($result['order']))
            ->response()
            ->setStatusCode($result['created'] ? 201 : 200)
            ->header('Cache-Control', 'private, no-store');
    }
}
