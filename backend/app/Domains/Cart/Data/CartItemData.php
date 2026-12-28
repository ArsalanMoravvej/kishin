<?php

namespace App\Domains\Cart\Data;

use App\Domains\Ship\Data\ParentData;

final class CartItemData extends ParentData
{
    /** @param list<int> $extra_ids */
    public function __construct(
        public readonly string $slug,
        public readonly int $quantity,
        public readonly ?int $variant_id = null,
        public readonly array $extra_ids = [],
    ) {}
}
