<?php

namespace App\Domains\Checkout\Actions;

use App\Domains\Cart\Actions\ValidateCartAction;
use App\Domains\Cart\Data\CartData;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;

final class ReviewPickupCheckoutAction extends ParentAction
{
    public function __construct(private readonly ValidateCartAction $validateCart) {}

    /** @return array<string, mixed> */
    public function handle(User $user, CartData $cart, ?int $acceptedTotal): array
    {
        $customer = $user->customer()->first();
        $user->setRelation('customer', $customer);
        $profileComplete = $customer !== null && filled($customer->first_name) && filled($customer->last_name);
        $quote = $this->validateCart->handle($cart, $user);
        $priceIncreased = $quote['can_checkout'] && $acceptedTotal !== null && $quote['total_toman'] > $acceptedTotal;

        return [
            'customer' => $user,
            'fulfillment' => 'pickup',
            'cart' => $quote,
            'accepted_total_toman' => $acceptedTotal,
            'price_increased' => $priceIncreased,
            'can_continue' => $profileComplete && $quote['can_checkout'] && ! $priceIncreased,
        ];
    }
}
