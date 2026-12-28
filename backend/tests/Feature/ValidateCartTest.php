<?php

namespace Tests\Feature;

use App\Domains\Menu\Enums\MenuSaleType;
use App\Models\MenuCategory;
use App\Models\MenuProduct;
use App\Models\MenuProductExtra;
use App\Models\MenuProductVariant;
use Database\Seeders\DemoMenuSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

final class ValidateCartTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = '/api/v1/cart/validate';

    public function test_guest_cart_uses_independent_variant_prices_and_full_price_extras(): void
    {
        $pizza = $this->pizza();
        $pizza->update(['sale_type' => MenuSaleType::FixedPrice, 'sale_amount' => 200000]);
        $variant = MenuProductVariant::factory()->for($pizza, 'product')->create([
            'price_toman' => 400000, 'sale_type' => MenuSaleType::Percentage, 'sale_amount' => 10,
        ]);
        $extra = MenuProductExtra::factory()->for($pizza, 'product')->create();

        $this->postJson(self::URL, ['items' => [
            ['slug' => 'pizza', 'quantity' => 2, 'variant_id' => $variant->id, 'extra_ids' => [$extra->id]],
            ['slug' => 'pizza', 'quantity' => 1, 'variant_id' => $variant->id, 'extra_ids' => [$extra->id]],
        ]])->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertJsonPath('data.items.0.unit_price_toman', 400000)
            ->assertJsonPath('data.items.0.extras_price_toman', 50000)
            ->assertJsonPath('data.items.0.total_price_toman', 820000)
            ->assertJsonPath('data.subtotal_before_discounts_toman', 1350000)
            ->assertJsonPath('data.sale_discount_toman', 120000)
            ->assertJsonPath('data.subtotal_toman', 1230000)
            ->assertJsonPath('data.can_checkout', true);
    }

    public function test_order_limits_use_total_quantity_and_price_before_sales(): void
    {
        $pizza = $this->pizza();
        $pizza->update(['sale_type' => MenuSaleType::FixedPrice, 'sale_amount' => 110000]);
        $extra = MenuProductExtra::factory()->for($pizza, 'product')->create();
        config(['cart.maximum_quantity' => 1, 'cart.minimum_order_toman' => 300000]);

        $line = ['slug' => 'pizza', 'quantity' => 1, 'extra_ids' => [$extra->id]];
        $this->postJson(self::URL, ['items' => [$line]])->assertOk()
            ->assertJsonPath('data.subtotal_before_discounts_toman', 330000)
            ->assertJsonPath('data.subtotal_toman', 160000)
            ->assertJsonPath('data.can_checkout', true);

        $this->postJson(self::URL, ['items' => [$line, $line]])->assertOk()
            ->assertJsonPath('data.issues.0.code', 'maximum_quantity')
            ->assertJsonPath('data.can_checkout', false);

        $this->postJson(self::URL, ['items' => [['slug' => 'pizza', 'quantity' => 1]]])->assertOk()
            ->assertJsonPath('data.issues.0.code', 'minimum_order')
            ->assertJsonPath('data.can_checkout', false);
    }

    public function test_invalid_configurations_stay_in_the_response_without_charging_for_them(): void
    {
        $pizza = $this->pizza();
        $other = MenuProduct::query()->where('slug', 'pesto')->firstOrFail();
        $variant = MenuProductVariant::factory()->for($pizza, 'product')->create();
        $wrongExtra = MenuProductExtra::factory()->for($other, 'product')->create();
        $wrongVariant = MenuProductVariant::factory()->for($other, 'product')->create();

        $other->update(['is_available' => false]);
        MenuProduct::query()->where('slug', 'alfredo')->update(['is_published' => false]);
        MenuCategory::query()->where('slug', 'sandwich')->update(['is_published' => false]);

        $this->postJson(self::URL, ['items' => [
            ['slug' => 'pizza', 'quantity' => 1],
            ['slug' => 'pizza', 'quantity' => 1, 'variant_id' => $variant->id, 'extra_ids' => [$wrongExtra->id]],
            ['slug' => 'pizza', 'quantity' => 1, 'variant_id' => $wrongVariant->id],
            ['slug' => 'pesto', 'quantity' => 1],
            ['slug' => 'alfredo', 'quantity' => 1],
            ['slug' => 'sandwich', 'quantity' => 1],
            ['slug' => 'no-such-product', 'quantity' => 1],
        ]])->assertOk()->assertJsonCount(7, 'data.items')
            ->assertJsonPath('data.items.0.issues.0.code', 'variant_required')
            ->assertJsonPath('data.items.1.issues.0.extra_id', $wrongExtra->id)
            ->assertJsonPath('data.items.2.issues.0.code', 'variant_unavailable')
            ->assertJsonPath('data.items.3.issues.0.code', 'product_unavailable')
            ->assertJsonPath('data.items.4.name', null)
            ->assertJsonPath('data.items.5.status', 'removed')
            ->assertJsonPath('data.items.6.status', 'removed')
            ->assertJsonPath('data.subtotal_toman', 0)
            ->assertJsonPath('data.can_checkout', false);
    }

    public function test_requests_cannot_supply_prices_or_duplicate_an_extra_on_one_line(): void
    {
        $this->postJson(self::URL, ['items' => []])->assertOk()
            ->assertJsonPath('data.items', [])
            ->assertJsonPath('data.can_checkout', false);

        $this->postJson(self::URL, ['items' => [['slug' => 'pizza', 'quantity' => 1, 'price_toman' => 1]]])
            ->assertUnprocessable()->assertJsonValidationErrors('items.0');
        $this->postJson(self::URL, ['items' => [['slug' => 'pizza', 'quantity' => 0, 'extra_ids' => [1, 1]]]])
            ->assertUnprocessable()->assertJsonValidationErrors(['items.0.quantity', 'items.0.extra_ids']);
    }

    private function pizza(): MenuProduct
    {
        $this->seed(DemoMenuSeeder::class);

        return MenuProduct::query()->where('slug', 'pizza')->firstOrFail();
    }
}
