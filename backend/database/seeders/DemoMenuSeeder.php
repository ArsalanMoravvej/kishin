<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use Illuminate\Database\Seeder;

final class DemoMenuSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $menu = [
            'pizza' => [0, 'پیتزا', [
                ['pizza', 'پیتزا مارگاریتا', 'خمیر دست‌ساز، سس گوجه و پنیر موزارلا', 280000],
            ]],
            'pasta' => [1, 'پاستا', [
                ['alfredo', 'پاستا آلفردو', 'فتوچینی با سس خامه‌ای و مرغ', 310000],
                ['pesto', 'پاستا پستو', 'پنه با سس ریحان، مغز کاج و پارمزان', 285000],
            ]],
            'sandwich' => [2, 'ساندویچ', [
                ['sandwich', 'ساندویچ مرغ گریل', 'نان تازه، مرغ گریل، کاهو و سس مخصوص', 245000],
            ]],
        ];

        foreach ($menu as $categorySlug => [$categoryOrder, $categoryName, $products]) {
            $category = MenuCategory::query()->firstOrCreate(
                ['slug' => $categorySlug],
                ['name' => $categoryName, 'sort_order' => $categoryOrder, 'is_published' => true],
            );

            foreach ($products as $order => [$slug, $name, $description, $price]) {
                $category->products()->firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'description' => $description,
                        'price_toman' => $price,
                        'sort_order' => $order,
                        'is_published' => true,
                    ],
                );
            }
        }
    }
}
