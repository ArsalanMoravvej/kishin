<?php

namespace App\Domains\Cart\Data;

use App\Domains\Cart\Enums\PromoDiscountType;
use App\Domains\Ship\Data\ParentData;

final class PromoCodeData extends ParentData
{
    /**
     * @param  list<int>  $category_ids
     * @param  list<int>  $product_ids
     * @param  list<int>  $variant_ids
     */
    public function __construct(
        public readonly string $code,
        public readonly PromoDiscountType $discount_type,
        public readonly int $amount,
        public readonly bool $applies_to_all,
        public readonly bool $is_active,
        public readonly array $category_ids,
        public readonly array $product_ids,
        public readonly array $variant_ids,
        public readonly ?string $starts_at = null,
        public readonly ?string $ends_at = null,
        public readonly ?int $redemption_limit = null,
        public readonly ?int $customer_limit = null,
    ) {}
}
