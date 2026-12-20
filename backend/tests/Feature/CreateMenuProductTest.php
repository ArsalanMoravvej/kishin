<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class CreateMenuProductTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = '/api/v1/admin/menu/categories/pasta/products';

    public function test_only_granted_verified_accounts_can_create_menu_products(): void
    {
        $customer = User::factory()->create(['phone' => '09121234567', 'phone_verified_at' => now()]);
        $category = MenuCategory::query()->create([
            'slug' => 'pasta',
            'name' => 'پاستا',
            'is_published' => true,
        ]);
        $category->products()->create([
            'slug' => 'pesto', 'name' => 'پستو', 'description' => 'سس ریحان', 'price_toman' => 270000, 'sort_order' => 10,
        ]);
        $dish = ['name' => 'پاستا آلفردو', 'description' => 'با مرغ و سس خامه‌ای', 'price_toman' => '۳۱۰۰۰۰'];

        $this->postJson(self::ENDPOINT, $dish)->assertUnauthorized();
        $this->actingAs($customer)->postJson(self::ENDPOINT, $dish)
            ->assertForbidden()->assertJsonPath('message', __('menu.staff_only'));
        $this->assertDatabaseCount('menu_products', 1);

        $this->assertSame(Command::SUCCESS, Artisan::call('menu:access', ['phone' => '۰۹۱۲۱۲۳۴۵۶۷', 'access' => 'grant']));
        $this->actingAs($customer->refresh());
        $this->getJson('/api/v1/auth/me')->assertJsonPath('data.can_manage_menu', true);
        $created = $this->postJson(self::ENDPOINT, $dish)
            ->assertCreated()
            ->assertJsonPath('data.price_toman', 310000)
            ->assertJsonPath('data.is_published', false)
            ->assertJsonPath('data.is_available', true);

        $this->assertDatabaseHas('menu_products', [
            'menu_category_id' => $category->id,
            'slug' => $created->json('data.slug'),
            'sort_order' => 11,
        ]);
        $this->getJson('/api/v1/menu')->assertJsonCount(0, 'data.0.products');

        $this->postJson(self::ENDPOINT, [...$dish, 'is_published' => true, 'is_available' => false])->assertCreated();
        $this->getJson('/api/v1/menu')->assertJsonPath('data.0.products.0.is_available', false);

        $this->assertSame(Command::SUCCESS, Artisan::call('menu:access', ['phone' => $customer->phone, 'access' => 'revoke']));
        $this->actingAs($customer->refresh());
        $this->getJson('/api/v1/auth/me')->assertJsonPath('data.can_manage_menu', false);
        $this->postJson(self::ENDPOINT, $dish)->assertForbidden();
    }

    public function test_invalid_input_and_unknown_categories_do_not_create_products(): void
    {
        $staff = User::factory()->create(['phone_verified_at' => now()]);
        $staff->can_manage_menu = true;
        $staff->save();

        $this->actingAs($staff)->postJson(self::ENDPOINT, ['price_toman' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'description', 'price_toman']);
        $this->postJson(self::ENDPOINT, ['name' => 'پاستا', 'description' => 'سس ریحان', 'price_toman' => 280000])
            ->assertNotFound()
            ->assertJsonPath('message', __('menu.category_missing'));
        $this->assertDatabaseCount('menu_products', 0);
    }

    public function test_menu_access_cannot_be_granted_to_an_unverified_account(): void
    {
        User::factory()->create(['phone' => '09121234567']);

        $this->assertSame(Command::FAILURE, Artisan::call('menu:access', ['phone' => '09121234567', 'access' => 'grant']));
        $this->assertDatabaseHas('users', ['phone' => '09121234567', 'can_manage_menu' => false]);
    }
}
