<?php

namespace Database\Factories;

use App\Models\MenuProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuProductVariant>
 */
final class MenuProductVariantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'متوسط',
            'price_toman' => 350000,
        ];
    }
}
