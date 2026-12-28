<?php

namespace Database\Factories;

use App\Domains\Cart\Enums\PromoDiscountType;
use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<PromoCode> */
final class PromoCodeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'code' => 'DEMO-'.Str::random(10),
            'discount_type' => PromoDiscountType::Percentage,
            'amount' => 10,
            'applies_to_all' => true,
        ];
    }
}
