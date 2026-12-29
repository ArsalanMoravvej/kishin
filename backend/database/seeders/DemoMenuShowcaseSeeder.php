<?php

namespace Database\Seeders;

use App\Domains\Menu\Enums\MenuSaleType;
use App\Models\MenuCategory;
use App\Models\MenuProduct;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class DemoMenuShowcaseSeeder extends Seeder
{
    private const PHOTO_DIR = 'demo-menu-photos/';

    private const MENU = [
        'pizza' => ['پیتزا', [
            'pizza' => ['پیتزا مارگاریتا', 'خمیر دست‌ساز، سس گوجه، موزارلا و ریحان تازه', 280000],
            'pepperoni' => ['پیتزا پپرونی', 'پپرونی، موزارلا و سس گوجه با کمی فلفل', 345000],
            'mushroom-pizza' => ['پیتزا قارچ', 'قارچ‌ تفت‌داده، موزارلا و سبزی معطر', 330000],
            'vegetable-pizza' => ['پیتزا سبزیجات', 'فلفل دلمه‌ای، زیتون، قارچ و پنیر موزارلا', 295000],
        ]],
        'pasta' => ['پاستا', [
            'alfredo' => ['پاستا آلفردو', 'فتوچینی با مرغ گریل، سس خامه‌ای و پارمزان', 310000],
            'pesto' => ['پاستا پستو', 'فتوچینی با سس ریحان، مغز کاج و پارمزان', 285000],
            'arrabbiata' => ['پنه آرابیاتا', 'پنه با سس گوجهٔ تند، سیر و جعفری', 265000],
            'bolognese' => ['اسپاگتی بلونز', 'اسپاگتی با سس گوشت و گوجهٔ آرام‌پز', 340000],
        ]],
        'sandwich' => ['ساندویچ', [
            'sandwich' => ['ساندویچ مرغ گریل', 'مرغ گریل با کاهو، گوجه و سس مخصوص', 245000],
            'roast-beef' => ['ساندویچ رست‌بیف', 'گوشت گوسالهٔ برشته و پنیر در نان تست‌شده', 385000],
            'crispy-chicken' => ['ساندویچ مرغ سوخاری', 'مرغ ترد با کاهو و سس مخصوص', 285000],
        ]],
        'sides' => ['پیش‌غذا و سالاد', [
            'french-fries' => ['سیب‌زمینی سرخ‌کرده', 'سیب‌زمینی خلالی ترد با نمک دریایی', 120000],
            'garlic-bread' => ['نان سیر', 'نان برشته با کرهٔ سیر و سبزیجات معطر', 95000],
            'caesar-salad' => ['سالاد سزار', 'کاهو، نان برشته، پارمزان و سس سزار', 220000],
        ]],
    ];

    private const VARIANTS = [
        'pizza' => [
            'متوسط' => ['price_toman' => 280000],
            'بزرگ' => ['price_toman' => 400000, 'sale_type' => MenuSaleType::Percentage, 'sale_amount' => 10],
        ],
        'pepperoni' => [
            'متوسط' => ['price_toman' => 345000],
            'بزرگ' => ['price_toman' => 485000, 'sale_type' => MenuSaleType::FixedPrice, 'sale_amount' => 450000],
            'خانواده' => ['price_toman' => 620000, 'is_available' => false],
        ],
        'alfredo' => [
            'تک‌نفره' => ['price_toman' => 310000],
            'دونفره' => ['price_toman' => 545000],
        ],
    ];

    private const EXTRAS = [
        'pizza' => [
            'پنیر اضافه' => ['price_toman' => 50000],
            'قارچ اضافه' => ['price_toman' => 35000],
        ],
        'pepperoni' => [
            'پپرونی اضافه' => ['price_toman' => 65000],
            'زیتون' => ['price_toman' => 28000, 'is_available' => false],
        ],
        'alfredo' => ['مرغ گریل اضافه' => ['price_toman' => 80000]],
        'roast-beef' => ['پنیر اضافه' => ['price_toman' => 45000]],
        'french-fries' => ['سس پنیر' => ['price_toman' => 30000]],
        'caesar-salad' => ['مرغ گریل' => ['price_toman' => 80000]],
    ];

    private const PHOTO_GALLERIES = [
        'pizza' => ['pizza-detail.jpg'],
        'roast-beef' => ['roast-beef-detail.jpg'],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->checkPhotos();
        $featured = [];
        foreach (array_keys(self::MENU) as $categoryOrder => $slug) {
            [$name, $dishes] = self::MENU[$slug];
            $category = MenuCategory::query()->firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'sort_order' => $categoryOrder,
                'is_published' => true,
            ]);

            foreach (array_keys($dishes) as $productOrder => $productSlug) {
                [$name, $description, $price] = $dishes[$productSlug];
                $product = MenuProduct::query()->firstOrNew(['slug' => $productSlug], [
                    'name' => $name,
                    'description' => $description,
                    'price_toman' => $price,
                    'sort_order' => $productOrder,
                    'is_published' => true,
                    ...$this->samplePricing($productSlug),
                ]);
                if (! $product->exists) {
                    $category->products()->save($product);
                }

                foreach (self::VARIANTS[$productSlug] ?? [] as $option => $attributes) {
                    $product->variants()->firstOrCreate(['name' => $option], $attributes);
                }
                foreach (self::EXTRAS[$productSlug] ?? [] as $option => $attributes) {
                    $product->extras()->firstOrCreate(['name' => $option], $attributes);
                }

                $this->attachPhotos($product);
                if (in_array($productSlug, ['pizza', 'alfredo', 'roast-beef', 'caesar-salad'], true)) {
                    $featured[] = ['menu_product_id' => $product->id, 'position' => count($featured) + 1];
                }
            }
        }

        if (! DB::table('menu_featured_products')->exists()) {
            DB::table('menu_featured_products')->insertOrIgnore($featured);
        }
    }

    private function checkPhotos(): void
    {
        $disk = Storage::disk('local');
        foreach (self::MENU as [, $dishes]) {
            foreach (array_keys($dishes) as $slug) {
                foreach ($this->photoFiles($slug) as $file) {
                    if (! $disk->exists(self::PHOTO_DIR.$file)) {
                        throw new RuntimeException("Demo photo {$file} is missing. From backend/ run: bash database/seeders/assets/menu/download.sh");
                    }
                }
            }
        }
    }

    /** @return list<string> */
    private function photoFiles(string $slug): array
    {
        return [$slug.'.jpg', ...(self::PHOTO_GALLERIES[$slug] ?? [])];
    }

    /** @return array{sale_type?: MenuSaleType, sale_amount?: int, is_available?: bool} */
    private function samplePricing(string $slug): array
    {
        return match ($slug) {
            'arrabbiata' => ['sale_type' => MenuSaleType::FixedPrice, 'sale_amount' => 239000],
            'crispy-chicken' => ['sale_type' => MenuSaleType::Percentage, 'sale_amount' => 15],
            'garlic-bread' => ['is_available' => false],
            default => [],
        };
    }

    private function attachPhotos(MenuProduct $product): void
    {
        $collection = MenuProduct::PHOTO_COLLECTION;
        $existing = $product->getMedia($collection)
            ->map(fn ($media) => $media->getCustomProperty('demo_menu_asset'))
            ->all();

        foreach ($this->photoFiles($product->slug) as $file) {
            if (in_array($file, $existing, true)) {
                continue;
            }

            $product->addMedia(Storage::disk('local')->path(self::PHOTO_DIR.$file))
                ->preservingOriginal()
                ->usingName($product->name)
                ->usingFileName('demo-'.$file)
                ->withCustomProperties(['demo_menu_asset' => $file])
                ->toMediaCollection($collection);
        }
    }
}
