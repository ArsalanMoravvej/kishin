<?php

namespace Tests\Feature;

use App\Domains\Menu\Enums\MenuSaleType;
use App\Models\Customer;
use App\Models\MenuProduct;
use App\Models\MenuProductExtra;
use App\Models\MenuProductVariant;
use App\Models\PromoCode;
use App\Models\User;
use Database\Seeders\DemoMenuSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CreatePickupOrderTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = '/api/v1/orders';

    private const INPUT = ['items' => [['slug' => 'pizza', 'quantity' => 1]], 'accepted_total_toman' => 280000];

    public function test_orders_require_a_verified_customer_and_valid_request_key(): void
    {
        $this->postJson(self::URL, self::INPUT)->assertUnauthorized();
        $this->actingAs(User::factory()->create(['phone_verified_at' => null]))
            ->postJson(self::URL, self::INPUT)->assertForbidden();

        $this->signIn();
        $this->postJson(self::URL, self::INPUT)->assertUnprocessable()
            ->assertJsonValidationErrors('idempotency_key');
        $this->postJson(self::URL, [...self::INPUT, 'accepted_total_toman' => null], $this->requestKey())
            ->assertUnprocessable()->assertJsonValidationErrors('accepted_total_toman');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_an_order_snapshots_the_quote_and_identical_retries_return_it(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $customer = $this->signIn();
        $pizza = MenuProduct::query()->where('slug', 'pizza')->firstOrFail();
        $variant = MenuProductVariant::factory()->for($pizza, 'product')->create([
            'price_toman' => 400000, 'sale_type' => MenuSaleType::Percentage, 'sale_amount' => 10,
        ]);
        $extra = MenuProductExtra::factory()->for($pizza, 'product')->create();
        PromoCode::factory()->create(['code' => 'ORDER20', 'amount' => 20]);

        $payload = [
            'items' => [['slug' => 'pizza', 'quantity' => 1, 'variant_id' => $variant->id, 'extra_ids' => [$extra->id]]],
            'accepted_total_toman' => 338000,
            'promo_code' => 'ORDER20',
        ];
        $headers = $this->requestKey();
        $response = $this->postJson(self::URL, $payload, $headers)->assertCreated()
            ->assertHeaderContains('Cache-Control', 'no-store')
            ->assertJsonPath('data.status', 'pending_payment')
            ->assertJsonPath('data.fulfillment', 'pickup')
            ->assertJsonPath('data.contact.first_name', $customer->first_name)
            ->assertJsonPath('data.items.0.name', $pizza->name)
            ->assertJsonPath('data.items.0.variant_name', $variant->name)
            ->assertJsonPath('data.items.0.extras.0.name', $extra->name)
            ->assertJsonPath('data.sale_discount_toman', 40000)
            ->assertJsonPath('data.promo_discount_toman', 72000)
            ->assertJsonPath('data.total_toman', 338000)
            ->assertJsonMissingPath('data.idempotency_key');
        $this->assertTrue(Str::isUlid($response->json('data.reference')));

        $customer->update(['first_name' => 'نام جدید']);
        $pizza->update(['is_available' => false]);
        $extra->update(['name' => 'افزودنی جدید']);
        $this->postJson(self::URL, [...$payload, 'promo_code' => 'order20'], $headers)->assertOk()
            ->assertExactJson($response->json());
        $this->postJson(self::URL, [...$payload, 'accepted_total_toman' => 400000], $headers)->assertConflict()
            ->assertJsonPath('message', __('order.request_key_conflict'));

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('promo_code_redemptions', 0);
    }

    public function test_needing_review_does_not_consume_the_request_key_or_save_an_order(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $this->signIn();
        $key = $this->requestKey();
        $pizza = MenuProduct::query()->where('slug', 'pizza')->firstOrFail();
        $pizza->update(['price_toman' => 310000]);

        $this->postJson(self::URL, self::INPUT, $key)->assertConflict()
            ->assertJsonPath('data.price_increased', true)
            ->assertJsonPath('data.cart.total_toman', 310000);

        $this->postJson(self::URL, [...self::INPUT, 'accepted_total_toman' => 310000, 'promo_code' => 'MISSING'], $key)
            ->assertConflict()->assertJsonPath('data.cart.promo.status', 'inactive');
        $this->assertDatabaseCount('orders', 0);

        $pizza->update(['price_toman' => 260000]);
        $this->postJson(self::URL, self::INPUT, $key)->assertCreated()
            ->assertJsonPath('data.total_toman', 260000);
    }

    public function test_request_keys_are_scoped_to_the_sign_in_account(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $key = $this->requestKey();
        $this->signIn();
        $first = $this->postJson(self::URL, self::INPUT, $key)->assertCreated()->json('data.reference');
        $this->signIn();
        $second = $this->postJson(self::URL, self::INPUT, $key)->assertCreated()->json('data.reference');

        $this->assertNotSame($first, $second);
        $this->assertDatabaseCount('orders', 2);
    }

    private function signIn(): Customer
    {
        $customer = Customer::factory()->create();
        $this->actingAs($customer->user()->firstOrFail());

        return $customer;
    }

    /** @return array<string, string> */
    private function requestKey(): array
    {
        return ['Idempotency-Key' => (string) Str::uuid()];
    }
}
