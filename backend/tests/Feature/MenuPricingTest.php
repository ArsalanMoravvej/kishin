<?php

namespace Tests\Feature;

use App\Domains\Menu\Enums\MenuSaleType;
use App\Models\MenuProduct;
use App\Models\MenuProductExtra;
use App\Models\MenuProductVariant;
use Database\Seeders\DemoMenuSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

final class MenuPricingTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_existing_products_keep_their_base_price_without_pricing_options(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $pizza = MenuProduct::query()->where('slug', 'pizza')->firstOrFail();

        $this->assertSame(280000, $pizza->price_toman);
        $this->assertNull($pizza->sale_type);
        $this->assertNull($pizza->sale_amount);
        $this->assertFalse($pizza->variants()->exists());
        $this->assertFalse($pizza->extras()->exists());
    }

    public function test_variants_keep_independent_prices_and_sales_with_extras_on_the_product(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $pizza = MenuProduct::query()->where('slug', 'pizza')->firstOrFail();

        $medium = MenuProductVariant::factory()->for($pizza, 'product')->create([
            'sale_type' => MenuSaleType::FixedPrice,
            'sale_amount' => 320000,
        ]);
        $large = MenuProductVariant::factory()->for($pizza, 'product')->create([
            'name' => 'بزرگ',
            'price_toman' => 400000,
            'is_available' => false,
            'sale_type' => MenuSaleType::Percentage,
            'sale_amount' => 10,
        ]);
        $extra = MenuProductExtra::factory()->for($pizza, 'product')->create();

        $this->assertEqualsCanonicalizing([$medium->id, $large->id], $pizza->variants->modelKeys());
        $this->assertSame(350000, $medium->refresh()->price_toman);
        $this->assertTrue($medium->is_available);
        $this->assertSame(MenuSaleType::FixedPrice, $medium->sale_type);
        $this->assertSame(320000, $medium->sale_amount);
        $this->assertSame(400000, $large->refresh()->price_toman);
        $this->assertFalse($large->is_available);
        $this->assertSame(MenuSaleType::Percentage, $large->sale_type);
        $this->assertSame(10, $large->sale_amount);
        $this->assertSame([$extra->id], $pizza->extras->modelKeys());
        $this->assertSame(50000, $extra->price_toman);
    }
}
