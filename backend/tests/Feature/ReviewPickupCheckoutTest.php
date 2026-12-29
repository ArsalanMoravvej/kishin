<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MenuProduct;
use App\Models\User;
use Database\Seeders\DemoMenuSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

final class ReviewPickupCheckoutTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = '/api/v1/checkout/pickup/review';

    private const CART = ['items' => [['slug' => 'pizza', 'quantity' => 1]], 'accepted_total_toman' => 280000];

    public function test_guest_and_unverified_users_cannot_review_checkout(): void
    {
        $this->postJson(self::URL, [])->assertUnauthorized();

        $user = User::factory()->create(['phone_verified_at' => null]);
        $this->actingAs($user)->postJson(self::URL, self::CART)->assertForbidden()
            ->assertJsonPath('message', __('checkout.verify_phone'));
    }

    public function test_missing_profile_blocks_continuing_without_hiding_the_cart(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $user = User::factory()->create(['phone' => '09110000000', 'phone_verified_at' => now()]);
        $this->actingAs($user)->postJson(self::URL, self::CART)->assertOk()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertJsonPath('data.customer.phone', '09110000000')
            ->assertJsonPath('data.customer.is_complete', false)
            ->assertJsonPath('data.cart.total_toman', 280000)
            ->assertJsonPath('data.can_continue', false);

        $this->putJson('/api/v1/customer/profile', ['first_name' => 'علی', 'last_name' => 'احمدی'])->assertOk();
        $this->postJson(self::URL, self::CART)->assertOk()->assertJsonPath('data.can_continue', true);
    }

    public function test_review_reprices_the_cart_and_requires_price_increase_acceptance(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $customer = Customer::factory()->create();
        $user = $customer->user()->firstOrFail();
        $this->actingAs($user);
        $pizza = MenuProduct::query()->where('slug', 'pizza')->firstOrFail();
        $pizza->update(['price_toman' => 300000]);

        $this->postJson(self::URL, self::CART)->assertOk()
            ->assertJsonPath('data.fulfillment', 'pickup')
            ->assertJsonPath('data.cart.total_toman', 300000)
            ->assertJsonPath('data.price_increased', true)
            ->assertJsonPath('data.can_continue', false);
        $this->postJson(self::URL, [...self::CART, 'accepted_total_toman' => 300000])->assertOk()
            ->assertJsonPath('data.price_increased', false)
            ->assertJsonPath('data.can_continue', true);

        $pizza->update(['price_toman' => 250000]);
        $this->postJson(self::URL, self::CART)->assertOk()
            ->assertJsonPath('data.cart.total_toman', 250000)
            ->assertJsonPath('data.price_increased', false)
            ->assertJsonPath('data.can_continue', true);
    }

    public function test_unavailable_food_and_invalid_promos_prevent_continuing(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $this->actingAs(Customer::factory()->create()->user()->firstOrFail());
        $this->postJson(self::URL, [...self::CART, 'promo_code' => 'INVALID'])->assertOk()
            ->assertJsonPath('data.cart.promo.status', 'inactive')
            ->assertJsonPath('data.can_continue', false);
        $this->postJson(self::URL, [...self::CART, 'items' => [['slug' => 'removed', 'quantity' => 1]]])->assertOk()
            ->assertJsonPath('data.cart.items.0.status', 'removed')
            ->assertJsonPath('data.can_continue', false);
    }
}
