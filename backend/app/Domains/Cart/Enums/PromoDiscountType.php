<?php

namespace App\Domains\Cart\Enums;

enum PromoDiscountType: string
{
    case Percentage = 'percentage';
    case FixedAmount = 'fixed_amount';
}
