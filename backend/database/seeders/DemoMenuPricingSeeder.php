<?php

namespace Database\Seeders;

use App\Domains\Menu\Enums\MenuSaleType;
use App\Models\MenuProduct;
use Illuminate\Database\Seeder;

final class DemoMenuPricingSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->call(DemoMenuSeeder::class);

        $pizza = MenuProduct::query()->where('slug', 'pizza')->firstOrFail();
        $pizza->variants()->firstOrCreate(['name' => 'متوسط'], ['price_toman' => 280000]);
        $pizza->variants()->firstOrCreate(['name' => 'بزرگ'], [
            'price_toman' => 400000,
            'sale_type' => MenuSaleType::Percentage,
            'sale_amount' => 10,
        ]);
        $pizza->extras()->firstOrCreate(['name' => 'پنیر اضافه'], ['price_toman' => 50000]);
    }
}
