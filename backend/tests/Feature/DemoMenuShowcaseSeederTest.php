<?php

namespace Tests\Feature;

use App\Models\MenuProduct;
use Database\Seeders\DemoMenuSeeder;
use Database\Seeders\DemoMenuShowcaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

final class DemoMenuShowcaseSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_showcase_imports_photos_and_pricing_without_overwriting_staff_changes(): void
    {
        $source = Storage::fake('local');
        Storage::fake('public');
        $manifest = file(database_path('seeders/assets/menu/downloads.tsv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $this->assertIsArray($manifest);
        $photo = base64_decode(
            '/9j/4AAQSkZJRgABAQAASABIAAD/4QBMRXhpZgAATU0AKgAAAAgAAYdpAAQAAAABAAAAGgAAAAAAA6AB'
                .'AAMAAAABAAEAAKACAAQAAAABAAAAAqADAAQAAAABAAAAAgAAAAD/7QA4UGhvdG9zaG9wIDMuMAA4QklN'
                .'BAQAAAAAAAA4QklNBCUAAAAAABDUHYzZjwCyBOmACZjs+EJ+/8AAEQgAAgACAwEiAAIRAQMRAf/EAB8A'
                .'AAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFB'
                .'BhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldY'
                .'WVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfI'
                .'ycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYH'
                .'CAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy'
                .'0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWG'
                .'h4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz'
                .'9PX29/j5+v/bAEMABgYGBgYGCgYGCg4KCgoOEg4ODg4SFxISEhISFxwXFxcXFxccHBwcHBwcHCIiIiIi'
                .'IicnJycnLCwsLCwsLCwsLP/bAEMBBwcHCwoLEwoKEy4fGh8uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLi4u'
                .'Li4uLi4uLi4uLi4uLi4uLi4uLi4uLi4uLv/dAAQAAf/aAAwDAQACEQMRAD8A8wooorxz6M//2Q==',
            true,
        );
        foreach ($manifest as $row) {
            [$filename] = explode("\t", $row, 2);
            $source->put('demo-menu-photos/'.$filename, $photo);
        }
        $this->seed(DemoMenuSeeder::class);
        $pizza = MenuProduct::query()->where('slug', 'pizza')->firstOrFail();
        $pizza->update(['price_toman' => 289000]);
        $pizza->addMedia($source->path('demo-menu-photos/pizza.jpg'))
            ->preservingOriginal()
            ->usingFileName('staff-upload.jpg')
            ->toMediaCollection(MenuProduct::PHOTO_COLLECTION);
        DB::table('menu_featured_products')->insert(['menu_product_id' => $pizza->id, 'position' => 1]);

        $this->seed(DemoMenuShowcaseSeeder::class);
        $this->seed(DemoMenuShowcaseSeeder::class);

        $this->assertDatabaseCount('menu_categories', 4);
        $this->assertDatabaseCount('menu_products', 14);
        $this->assertDatabaseCount('menu_product_variants', 7);
        $this->assertDatabaseCount('menu_product_extras', 8);
        $this->assertDatabaseCount('menu_featured_products', 1);
        $this->assertDatabaseCount('media', 17);
        $this->assertSame(289000, $pizza->refresh()->price_toman);
        $this->assertSame('staff-upload.jpg', $pizza->getFirstMedia(MenuProduct::PHOTO_COLLECTION)?->file_name);

        foreach (MenuProduct::query()->with('media')->get() as $product) {
            $photos = $product->getMedia(MenuProduct::PHOTO_COLLECTION);
            $this->assertTrue($photos->contains(fn ($photo) => $photo->getCustomProperty('demo_menu_asset') === $product->slug.'.jpg'));
            foreach ($photos as $photo) {
                Storage::disk('public')->assertExists($photo->getPathRelativeToRoot());
            }
        }

        $variant = $pizza->variants()->where('name', 'بزرگ')->firstOrFail();
        $extra = $pizza->extras()->where('name', 'پنیر اضافه')->firstOrFail();
        $this->postJson('/api/v1/cart/validate', ['items' => [[
            'slug' => 'pizza',
            'variant_id' => $variant->id,
            'extra_ids' => [$extra->id],
            'quantity' => 1,
        ]]])->assertOk()->assertJsonPath('data.total_toman', 410000);
    }

    public function test_missing_photos_are_reported_before_any_dishes_are_created(): void
    {
        Storage::fake('local');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('bash database/seeders/assets/menu/download.sh');

        try {
            $this->seed(DemoMenuShowcaseSeeder::class);
        } finally {
            $this->assertDatabaseCount('menu_products', 0);
        }
    }
}
