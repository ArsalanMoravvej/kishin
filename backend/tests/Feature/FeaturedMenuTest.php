<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class FeaturedMenuTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_it_keeps_selection_order_and_only_returns_available_published_dishes(): void
    {
        $visible = MenuCategory::query()->create([
            'slug' => 'pasta', 'name' => 'پاستا', 'is_published' => true,
        ]);
        $hidden = MenuCategory::query()->create(['slug' => 'hidden', 'name' => 'مخفی']);
        $dish = [
            'name' => 'پاستا',
            'description' => 'با سس مخصوص',
            'price_toman' => 280000,
            'is_published' => true,
        ];

        $first = $visible->products()->create([...$dish, 'slug' => 'pesto', 'sort_order' => 20]);
        $last = $visible->products()->create([...$dish, 'slug' => 'alfredo', 'sort_order' => 10]);
        $soldOut = $visible->products()->create([...$dish, 'slug' => 'sold-out', 'is_available' => false]);
        $draft = $visible->products()->create([...$dish, 'slug' => 'draft', 'is_published' => false]);
        $hiddenCategory = $hidden->products()->create([...$dish, 'slug' => 'hidden-category']);
        $visible->products()->create([...$dish, 'slug' => 'unselected']);

        foreach ([5 => $last, 1 => $soldOut, 2 => $first, 3 => $draft, 4 => $hiddenCategory] as $position => $product) {
            DB::table('menu_featured_products')->insert([
                'menu_product_id' => $product->id,
                'position' => $position,
            ]);
        }

        $this->getJson('/api/v1/menu/featured?sort=price_toman')
            ->assertOk()
            ->assertExactJson(['data' => [
                [
                    'slug' => 'pesto',
                    'name' => 'پاستا',
                    'description' => 'با سس مخصوص',
                    'image_url' => null,
                    'image_urls' => [],
                    'price_toman' => 280000,
                    'is_available' => true,
                ],
                [
                    'slug' => 'alfredo',
                    'name' => 'پاستا',
                    'description' => 'با سس مخصوص',
                    'image_url' => null,
                    'image_urls' => [],
                    'price_toman' => 280000,
                    'is_available' => true,
                ],
            ]]);
    }

    public function test_an_empty_selection_returns_an_empty_collection(): void
    {
        $this->getJson('/api/v1/menu/featured')->assertOk()->assertExactJson(['data' => []]);
    }
}
