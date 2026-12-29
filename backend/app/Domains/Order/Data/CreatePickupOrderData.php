<?php

namespace App\Domains\Order\Data;

use App\Domains\Cart\Data\CartData;
use App\Domains\Ship\Data\ParentData;

final class CreatePickupOrderData extends ParentData
{
    public function __construct(
        public readonly CartData $cart,
        public readonly int $acceptedTotal,
        public readonly string $idempotencyKey,
    ) {}
}
