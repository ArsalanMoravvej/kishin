<?php

namespace Database\Seeders;

use App\Domains\Cart\Enums\PromoDiscountType;
use App\Models\PromoCode;
use Illuminate\Database\Seeder;

final class DemoPromoCodeSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        PromoCode::query()->firstOrCreate(['code' => 'KISHIN10'], [
            'discount_type' => PromoDiscountType::Percentage,
            'amount' => 10,
            'applies_to_all' => true,
        ]);
    }
}
