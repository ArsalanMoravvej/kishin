<?php

namespace Tests\Feature;

use App\Models\MenuProduct;
use App\Models\User;
use Database\Seeders\DemoMenuSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

final class UpdateMenuProductPricingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = '/api/v1/admin/menu/products/pizza/pricing';

    private const INPUT = [
        'sale_type' => 'percentage',
        'sale_amount' => '۱۰',
        'variants' => [
            ['name' => 'بزرگ', 'price_toman' => '۴۰۰۰۰۰', 'is_available' => true, 'sale_type' => 'fixed_price', 'sale_amount' => 370000],
        ],
        'extras' => [
            ['name' => 'پنیر اضافه', 'price_toman' => 50000, 'is_available' => false],
        ],
    ];

    public function test_only_verified_staff_can_write_prices(): void
    {
        $this->putJson(self::URL, self::INPUT)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->putJson(self::URL, self::INPUT)->assertForbidden();
    }

    public function test_staff_can_save_read_and_replace_pricing(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $this->signInStaff();

        $response = $this->putJson(self::URL, self::INPUT)->assertOk()
            ->assertJsonPath('data.sale_amount', 10)
            ->assertJsonPath('data.variants.0.price_toman', 400000)
            ->assertJsonPath('data.variants.0.sale_amount', 370000)
            ->assertJsonPath('data.extras.0.is_available', false);
        $id = $response->json('data.variants.0.id');

        $this->getJson('/api/v1/admin/menu')->assertOk()
            ->assertJsonPath('data.0.products.0.pricing.variants.0.id', $id)
            ->assertJsonPath('data.0.products.0.pricing.extras.0.price_toman', 50000);

        $this->putJson(self::URL, [
            'sale_type' => null,
            'variants' => [['id' => $id, 'name' => 'بزرگ', 'price_toman' => 420000, 'is_available' => false]],
            'extras' => [],
        ])->assertOk()
            ->assertJsonPath('data.sale_amount', null)
            ->assertJsonPath('data.variants.0.id', $id)
            ->assertJsonPath('data.variants.0.is_available', false)
            ->assertJsonPath('data.variants.0.sale_type', null)
            ->assertJsonCount(0, 'data.extras');
        $this->assertDatabaseCount('menu_product_extras', 0);
    }

    public function test_invalid_sales_and_foreign_options_do_not_change_pricing(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $this->signInStaff();
        $other = MenuProduct::query()->where('slug', 'pesto')->firstOrFail();
        $extra = $other->extras()->create(['name' => 'قارچ', 'price_toman' => 25000]);

        $this->putJson(self::URL, [...self::INPUT, 'sale_amount' => 101])
            ->assertUnprocessable()->assertJsonValidationErrors('sale_amount');
        $this->putJson(self::URL, [...self::INPUT, 'sale_type' => 'fixed_price', 'sale_amount' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('sale_amount');
        $this->putJson(self::URL, [...self::INPUT, 'extras' => [[...self::INPUT['extras'][0], 'id' => $extra->id]]])
            ->assertUnprocessable()->assertJsonValidationErrors('extras.0.id');

        $this->assertDatabaseHas('menu_products', ['slug' => 'pizza', 'sale_type' => null]);
        $this->assertDatabaseHas('menu_product_extras', ['id' => $extra->id, 'price_toman' => 25000]);
        $this->assertDatabaseCount('menu_product_variants', 0);
    }

    private function signInStaff(): void
    {
        $staff = User::factory()->create(['phone_verified_at' => now()]);
        $staff->can_manage_menu = true;
        $staff->save();

        $this->actingAs($staff);
    }
}
