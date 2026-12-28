<?php

namespace App\Domains\Menu\Data;

use App\Domains\Menu\Enums\MenuSaleType;
use App\Domains\Ship\Data\ParentData;

final class MenuPricingData extends ParentData
{
    /**
     * @param  list<MenuPricingOptionData>  $variants
     * @param  list<MenuPricingOptionData>  $extras
     */
    public function __construct(
        public readonly array $variants,
        public readonly array $extras,
        public readonly ?MenuSaleType $sale_type,
        public readonly ?int $sale_amount,
    ) {}
}
