<?php

namespace Tests\Feature;

use App\Models\MenuCategory;
use App\Models\MenuProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class UploadMenuProductPhotosTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = '/api/v1/admin/menu/products/pesto/photos';

    public function test_staff_can_append_photos_and_the_public_menu_uses_the_first_as_cover(): void
    {
        Storage::fake('public');
        $category = MenuCategory::query()->create(['name' => 'پاستا', 'slug' => 'pasta', 'is_published' => true]);
        $product = $category->products()->create([
            'name' => 'پستو', 'slug' => 'pesto', 'description' => 'سس ریحان', 'price_toman' => 270000,
            'image_url' => 'https://example.test/legacy.png', 'is_published' => true,
        ]);
        $this->getJson('/api/v1/menu')
            ->assertJsonPath('data.0.products.0.image_urls', ['https://example.test/legacy.png']);
        $this->post(self::ENDPOINT, ['photos' => [$this->photo()]], ['Accept' => 'application/json'])
            ->assertUnauthorized();
        $staff = User::factory()->create(['phone_verified_at' => now()]);
        $this->actingAs($staff)->post(self::ENDPOINT, ['photos' => [$this->photo()]], ['Accept' => 'application/json'])
            ->assertForbidden();

        $staff->can_manage_menu = true;
        $staff->save();
        $this->actingAs($staff)->post(self::ENDPOINT, [
            'photos' => [$this->photo(), $this->photo()],
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonCount(2, 'data.image_urls');
        $this->post(self::ENDPOINT, [
            'photos' => [$this->photo()],
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonCount(3, 'data.image_urls');

        $photos = $product->refresh()->getMedia(MenuProduct::PHOTO_COLLECTION);
        foreach ($photos as $photo) {
            Storage::disk('public')->assertExists($photo->getPathRelativeToRoot());
        }

        $this->getJson('/api/v1/menu')
            ->assertJsonPath('data.0.products.0.image_url', $photos->firstOrFail()->getUrl())
            ->assertJsonPath('data.0.products.0.image_urls', $photos->map->getUrl()->values()->all());

        $invalid = UploadedFile::fake()->createWithContent('invalid.png', 'This is not an image');
        $disguised = new UploadedFile($invalid->getPathname(), 'invalid.png', 'image/png', UPLOAD_ERR_OK, true);

        $this->post(self::ENDPOINT, [
            'photos' => [$this->photo(), $disguised],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('photos.1');
        $this->assertDatabaseCount('media', 3);
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'dish.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR4kAAAAASUVORK5CYII='),
        );
    }
}
