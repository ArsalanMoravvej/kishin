<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

final class EditMenuProductTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const CATALOG = '/api/v1/admin/menu';

    private const UPDATE = '/api/v1/admin/menu/products/pesto';

    public function test_staff_can_read_drafts_and_move_and_publish_a_product(): void
    {
        $origin = MenuCategory::query()->create(['name' => 'پاستا', 'slug' => 'pasta']);
        $destination = MenuCategory::query()->create([
            'name' => 'غذای ویژه', 'slug' => 'specials', 'is_published' => true,
        ]);
        $product = $origin->products()->create([
            'slug' => 'pesto', 'name' => 'پستو', 'description' => 'سس ریحان', 'price_toman' => 270000,
        ]);
        $staff = User::factory()->create(['phone_verified_at' => now()]);
        $staff->can_manage_menu = true;
        $staff->save();

        $payload = [
            'category_slug' => 'specials',
            'name' => 'پاستای پستو',
            'description' => 'با ریحان تازه',
            'price_toman' => '۳۱۰۰۰۰',
            'image_url' => null,
            'is_published' => true,
            'is_available' => false,
        ];

        $this->getJson(self::CATALOG)->assertUnauthorized();
        $this->putJson(self::UPDATE, $payload)->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $this->getJson(self::CATALOG)->assertForbidden();
        $this->putJson(self::UPDATE, $payload)->assertForbidden();

        $this->actingAs($staff)->getJson(self::CATALOG)->assertOk()
            ->assertJsonPath('data.0.is_published', false)
            ->assertJsonPath('data.0.products.0.is_published', false);
        $this->getJson('/api/v1/menu')->assertJsonCount(0, 'data.0.products');
        $this->putJson(self::UPDATE, $payload)->assertOk()
            ->assertJsonPath('data.slug', 'pesto')
            ->assertJsonPath('data.price_toman', 310000)
            ->assertJsonPath('data.is_published', true)
            ->assertJsonPath('data.is_available', false);
        $this->assertDatabaseHas('menu_products', [
            'id' => $product->id, 'slug' => 'pesto', 'menu_category_id' => $destination->id,
        ]);
        $this->getJson('/api/v1/menu')->assertJsonPath('data.0.products.0.slug', 'pesto');

        $this->putJson(self::UPDATE, [...$payload, 'is_published' => false])->assertOk();
        $this->getJson('/api/v1/menu')->assertJsonCount(0, 'data.0.products');
    }
}
