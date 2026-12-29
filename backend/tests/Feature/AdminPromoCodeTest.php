<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\PromoCode;
use App\Models\User;
use Database\Seeders\DemoMenuSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class AdminPromoCodeTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = '/api/v1/admin/promo-codes';

    private const DATA = [
        'code' => 'weekend-15',
        'discount_type' => 'percentage',
        'amount' => '۱۵',
        'applies_to_all' => true,
        'is_active' => true,
        'category_ids' => [],
        'product_ids' => [],
        'variant_ids' => [],
        'redemption_limit' => 10,
        'customer_limit' => 2,
    ];

    public function test_only_verified_menu_staff_can_manage_codes(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->postJson(self::URL, self::DATA)->assertUnauthorized();
        $this->putJson(self::URL.'/1', self::DATA)->assertUnauthorized();

        $user = User::factory()->create(['phone_verified_at' => null]);
        $user->forceFill(['can_manage_menu' => true])->save();
        $this->actingAs($user)->getJson(self::URL)->assertForbidden();
        $this->postJson(self::URL, self::DATA)->assertForbidden();
        $this->putJson(self::URL.'/1', self::DATA)->assertForbidden();
        $this->assertDatabaseCount('promo_codes', 0);
    }

    public function test_staff_create_list_edit_and_deactivate_a_code_without_losing_usage_history(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $staff = $this->signInStaff();
        $category = MenuCategory::query()->where('slug', 'pizza')->firstOrFail();
        $data = [...self::DATA, 'applies_to_all' => false, 'category_ids' => [$category->id],
            'starts_at' => '2025-01-03T08:30:00+03:30', 'ends_at' => '2030-01-03T08:30:00+03:30'];

        $created = $this->postJson(self::URL, $data)->assertCreated()
            ->assertJsonPath('data.code', 'WEEKEND-15')
            ->assertJsonPath('data.amount', 15)
            ->assertJsonPath('data.starts_at', '2025-01-03T05:00:00+00:00')
            ->assertJsonPath('data.category_ids.0', $category->id);
        $id = $created->json('data.id');
        $this->getJson(self::URL)->assertOk()->assertHeaderContains('Cache-Control', 'no-store')
            ->assertJsonPath('data.0.customer_limit', 2);
        $this->postJson(self::URL, [...$data, 'code' => 'Weekend-15'])->assertUnprocessable()
            ->assertJsonValidationErrors('code');
        DB::table('promo_code_redemptions')->insert(['promo_code_id' => $id, 'user_id' => $staff->id, 'redeemed_at' => now()]);

        $this->putJson(self::URL.'/'.$id, [...$data, 'discount_type' => 'fixed_amount', 'amount' => 30000,
            'applies_to_all' => true, 'category_ids' => [], 'is_active' => false])->assertOk()
            ->assertJsonPath('data.discount_type', 'fixed_amount')
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.category_ids', []);
        $this->assertDatabaseCount('promo_code_redemptions', 1);
        $this->postJson('/api/v1/cart/validate', [
            'promo_code' => 'WEEKEND-15', 'items' => [['slug' => 'pizza', 'quantity' => 1]],
        ])->assertOk()->assertJsonPath('data.promo.status', 'inactive');
    }

    public function test_invalid_rules_and_missing_targets_do_not_change_a_code(): void
    {
        $this->signInStaff();
        $promo = PromoCode::factory()->create();
        $url = self::URL.'/'.$promo->id;
        $this->putJson($url, [...self::DATA, 'amount' => 101, 'customer_limit' => 0,
            'starts_at' => '2026-01-01T10:00:00+00:00', 'ends_at' => '2026-01-01T09:00:00+00:00'])
            ->assertUnprocessable()->assertJsonValidationErrors(['amount', 'customer_limit', 'ends_at']);
        $this->putJson($url, [...self::DATA, 'applies_to_all' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('applies_to_all');
        $this->putJson($url, [...self::DATA, 'applies_to_all' => false, 'variant_ids' => [99999]])
            ->assertUnprocessable()->assertJsonValidationErrors('variant_ids.0');

        $this->assertSame(10, $promo->refresh()->amount);
    }

    private function signInStaff(): User
    {
        $user = User::factory()->create(['phone_verified_at' => now()]);
        $user->forceFill(['can_manage_menu' => true])->save();
        $this->actingAs($user);

        return $user;
    }
}
