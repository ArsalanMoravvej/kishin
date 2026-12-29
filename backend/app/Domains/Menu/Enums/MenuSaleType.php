<?php

namespace App\Domains\Menu\Enums;

enum MenuSaleType: string
{
    case FixedPrice = 'fixed_price';
    case Percentage = 'percentage';

    public function accepts(?int $amount, int $price): bool
    {
        return $amount !== null && match ($this) {
            self::FixedPrice => $amount >= 0 && $amount < $price,
            self::Percentage => $amount >= 1 && $amount <= 100 && $price > 0,
        };
    }

    public function discountFor(int $price, ?int $amount): int
    {
        if ($amount === null || ! $this->accepts($amount, $price)) {
            return 0;
        }

        return match ($this) {
            self::FixedPrice => $price - $amount,
            self::Percentage => intdiv($price * $amount, 100),
        };
    }
}
