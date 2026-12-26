<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

final class MenuTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_and_customers_see_the_same_published_menu_in_display_order(): void
    {
        $pasta = MenuCategory::query()->create([
            'slug' => 'pasta', 'name' => 'پاستا', 'sort_order' => 20, 'is_published' => true,
        ]);
        $pizza = MenuCategory::query()->create([
            'slug' => 'pizza', 'name' => 'پیتزا', 'sort_order' => 10, 'is_published' => true,
        ]);
        $hidden = MenuCategory::query()->create(['slug' => 'hidden', 'name' => 'مخفی']);

        $item = ['description' => 'خمیر دست‌ساز', 'price_toman' => 280000, 'is_published' => true];
        $pizza->products()->create([
            'slug' => 'pepperoni', 'name' => 'پپرونی', 'sort_order' => 20, ...$item, 'price_toman' => 350000,
        ]);
        $pizza->products()->create([
            'slug' => 'margherita', 'name' => 'مارگاریتا', 'sort_order' => 10, 'is_available' => false, ...$item,
        ]);
        $pizza->products()->create([
            ...$item, 'slug' => 'draft-product', 'name' => 'پیش‌نویس', 'is_published' => false,
        ]);
        $hidden->products()->create(['slug' => 'hidden-product', 'name' => 'غذای مخفی', ...$item]);

        $guest = $this->getJson('/api/v1/menu')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'pizza')
            ->assertJsonPath('data.1.slug', $pasta->slug)
            ->assertJsonCount(2, 'data.0.products')
            ->assertJsonPath('data.0.products.0', [
                'slug' => 'margherita',
                'name' => 'مارگاریتا',
                'description' => 'خمیر دست‌ساز',
                'image_url' => null,
                'image_urls' => [],
                'price_toman' => 280000,
                'is_available' => false,
            ])
            ->assertJsonPath('data.0.products.1.slug', 'pepperoni')
            ->assertJsonPath('data.0.products.1.is_available', true);

        $this->actingAs(User::factory()->create())
            ->getJson('/api/v1/menu')
            ->assertOk()
            ->assertExactJson($guest->json());

        $this->getJson('/api/v1/menu?sort=-sort_order&product_sort=-price_toman')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', 'pasta')
            ->assertJsonPath('data.1.slug', 'pizza')
            ->assertJsonCount(2, 'data.1.products')
            ->assertJsonPath('data.1.products.0.slug', 'pepperoni')
            ->assertJsonPath('data.1.products.1.slug', 'margherita');
    }

    public function test_unsupported_sorts_are_rejected_even_when_the_menu_is_empty(): void
    {
        foreach (['sort=price_toman', 'product_sort=is_published'] as $query) {
            $this->getJson('/api/v1/menu?'.$query)
                ->assertBadRequest()
                ->assertJsonPath('message', __('menu.invalid_sort'));
        }
    }

    public function test_an_empty_menu_returns_an_empty_collection(): void
    {
        $this->getJson('/api/v1/menu')->assertOk()->assertExactJson(['data' => []]);
    }
}
