<?php

namespace App\Domains\Cart\Data;

use App\Domains\Ship\Data\ParentData;

final class CartData extends ParentData
{
    /** @param list<CartItemData> $items */
    public function __construct(public readonly array $items) {}
}
