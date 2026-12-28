<?php

namespace App\Domains\Menu\Data;

use App\Domains\Menu\Enums\MenuSaleType;
use App\Domains\Ship\Data\ParentData;

final class MenuPricingOptionData extends ParentData
{
    public function __construct(
        public readonly string $name,
        public readonly int $price_toman,
        public readonly bool $is_available,
        public readonly ?int $id = null,
        public readonly ?MenuSaleType $sale_type = null,
        public readonly ?int $sale_amount = null,
    ) {}
}
