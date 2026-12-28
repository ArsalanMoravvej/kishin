<?php

namespace Tests\Feature;

use App\Domains\Cart\Enums\PromoDiscountType;
use App\Domains\Menu\Enums\MenuSaleType;
use App\Models\MenuCategory;
use App\Models\MenuProduct;
use App\Models\MenuProductExtra;
use App\Models\MenuProductVariant;
use App\Models\PromoCode;
use App\Models\User;
use Database\Seeders\DemoMenuSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class QuotePromoCodeTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = '/api/v1/cart/validate';

    private const PIZZA = ['slug' => 'pizza', 'quantity' => 1];

    public function test_variant_code_stacks_after_a_menu_sale_and_does_not_discount_extras(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $pizza = MenuProduct::query()->where('slug', 'pizza')->firstOrFail();
        $variant = MenuProductVariant::factory()->for($pizza, 'product')->create([
            'price_toman' => 400000, 'sale_type' => MenuSaleType::Percentage, 'sale_amount' => 10,
        ]);
        $otherVariant = MenuProductVariant::factory()->for($pizza, 'product')->create();
        $extra = MenuProductExtra::factory()->for($pizza, 'product')->create();
        $promo = PromoCode::factory()->create(['code' => 'large20', 'amount' => 20, 'applies_to_all' => false]);
        $promo->variants()->attach($variant);

        $this->postJson(self::URL, ['promo_code' => 'large20', 'items' => [
            [...self::PIZZA, 'variant_id' => $variant->id, 'extra_ids' => [$extra->id]],
        ]])->assertOk()
            ->assertJsonPath('data.subtotal_before_discounts_toman', 450000)
            ->assertJsonPath('data.subtotal_toman', 410000)
            ->assertJsonPath('data.promo.code', 'LARGE20')
            ->assertJsonPath('data.promo.discount_toman', 72000)
            ->assertJsonPath('data.total_toman', 338000)
            ->assertJsonPath('data.can_checkout', true);

        $this->postJson(self::URL, ['promo_code' => 'LARGE20', 'items' => [
            [...self::PIZZA, 'variant_id' => $otherVariant->id],
        ]])->assertOk()->assertJsonPath('data.promo.status', 'not_eligible')
            ->assertJsonPath('data.can_checkout', false);
        $this->assertDatabaseCount('promo_code_redemptions', 0);
    }

    public function test_fixed_discount_is_capped_at_eligible_food_and_targets_can_overlap(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $pizza = MenuProduct::query()->where('slug', 'pizza')->firstOrFail();
        $category = MenuCategory::query()->where('slug', 'pizza')->firstOrFail();
        $extra = MenuProductExtra::factory()->for($pizza, 'product')->create();
        $promo = PromoCode::factory()->create([
            'code' => 'FIXED', 'applies_to_all' => false, 'discount_type' => PromoDiscountType::FixedAmount, 'amount' => 500000,
        ]);
        $promo->categories()->attach($category);
        $promo->products()->attach($pizza);

        $this->postJson(self::URL, ['promo_code' => 'FIXED', 'items' => [
            [...self::PIZZA, 'extra_ids' => [$extra->id]],
            ['slug' => 'alfredo', 'quantity' => 1],
        ]])->assertOk()
            ->assertJsonPath('data.promo.discount_toman', 280000)
            ->assertJsonPath('data.total_toman', 360000);
    }

    public function test_guest_previews_and_signed_in_customers_have_their_redemptions_checked(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $promo = PromoCode::factory()->create(['code' => 'LIMITED', 'redemption_limit' => 2, 'customer_limit' => 1]);
        DB::table('promo_code_redemptions')->insert([
            ['promo_code_id' => $promo->id, 'user_id' => $customer->id, 'redeemed_at' => now(), 'expires_at' => null, 'released_at' => null],
            ['promo_code_id' => $promo->id, 'user_id' => $other->id, 'redeemed_at' => null, 'expires_at' => now()->subMinute(), 'released_at' => null],
            ['promo_code_id' => $promo->id, 'user_id' => $other->id, 'redeemed_at' => null, 'expires_at' => now()->addMinute(), 'released_at' => now()],
        ]);
        $cart = ['promo_code' => 'LIMITED', 'items' => [self::PIZZA]];

        $this->postJson(self::URL, $cart)->assertOk()
            ->assertJsonPath('data.promo.status', 'preview')
            ->assertJsonPath('data.total_toman', 252000);
        $this->actingAs($customer)->postJson(self::URL, $cart)->assertOk()
            ->assertJsonPath('data.promo.status', 'customer_limit_reached')
            ->assertJsonPath('data.total_toman', 280000);
        $this->actingAs($other)->postJson(self::URL, $cart)->assertOk()
            ->assertJsonPath('data.promo.status', 'applied');

        DB::table('promo_code_redemptions')->insert([
            'promo_code_id' => $promo->id, 'user_id' => $other->id, 'expires_at' => now()->addMinutes(10),
        ]);

        $this->postJson(self::URL, $cart)->assertOk()
            ->assertJsonPath('data.promo.status', 'limit_reached')
            ->assertJsonPath('data.can_checkout', false);
        $this->assertDatabaseCount('promo_code_redemptions', 4);
    }

    public function test_code_is_valid_from_its_start_until_its_end_and_can_be_disabled(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $this->freezeTime();
        $cart = ['promo_code' => 'WINDOW', 'items' => [self::PIZZA]];
        $promo = PromoCode::factory()->create(['code' => 'WINDOW', 'starts_at' => now()->addSecond(), 'ends_at' => now()->addSeconds(2)]);

        $this->postJson(self::URL, $cart)->assertOk()->assertJsonPath('data.promo.status', 'inactive');
        $this->travel(1)->second();
        $this->postJson(self::URL, $cart)->assertOk()->assertJsonPath('data.promo.status', 'applied');
        $promo->update(['is_active' => false]);
        $this->postJson(self::URL, $cart)->assertOk()->assertJsonPath('data.promo.status', 'inactive');
        $promo->update(['is_active' => true]);
        $this->travel(1)->second();
        $this->postJson(self::URL, $cart)->assertOk()->assertJsonPath('data.promo.status', 'inactive');

        $this->postJson(self::URL, [...$cart, 'promo_code' => 'bad code'])->assertUnprocessable()
            ->assertJsonValidationErrors('promo_code');
    }
}
