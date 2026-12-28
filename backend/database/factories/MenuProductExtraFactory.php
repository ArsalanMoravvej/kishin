<?php

namespace Database\Factories;

use App\Models\MenuProductExtra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuProductExtra>
 */
final class MenuProductExtraFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'پنیر اضافه',
            'price_toman' => 50000,
        ];
    }
}
