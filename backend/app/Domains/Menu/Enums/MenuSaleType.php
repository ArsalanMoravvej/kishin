<?php

namespace App\Domains\Menu\Enums;

enum MenuSaleType: string
{
    case FixedPrice = 'fixed_price';
    case Percentage = 'percentage';
}
