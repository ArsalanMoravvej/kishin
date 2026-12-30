<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

final class StaffMenuSessionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string PASSWORD = 'a-local-staff-test-password';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'kishin.catalog_only' => true,
            'kishin.staff_password_hash' => password_hash(self::PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]),
        ]);
    }

    public function test_password_unlocks_menu_editing_and_logout_revokes_access(): void
    {
        $this->getJson('/api/v1/admin/session')->assertOk()->assertJsonPath('data.authenticated', false);
        $this->postJson('/api/v1/admin/menu/categories', ['name' => 'پیتزا'])->assertUnauthorized();
        $this->postJson('/api/v1/admin/session/login', ['password' => 'incorrect-password'])->assertUnprocessable();
        $this->getJson('/api/v1/admin/menu')->assertUnauthorized();

        $this->postJson('/api/v1/admin/session/login', ['password' => self::PASSWORD])
            ->assertOk()->assertJsonPath('data.authenticated', true);
        $this->assertGuest();

        $category = $this->postJson('/api/v1/admin/menu/categories', ['name' => 'پیتزا'])
            ->assertCreated()->assertJsonPath('data.name', 'پیتزا')->json('data.slug');
        $this->postJson('/api/v1/admin/menu/categories', ['name' => 'پیتزا'])
            ->assertOk()->assertJsonPath('data.slug', $category);
        $this->postJson("/api/v1/admin/menu/categories/{$category}/products", [
            'name' => 'پیتزا مارگاریتا',
            'description' => 'سس گوجه و موزارلا',
            'price_toman' => 280000,
            'is_published' => true,
        ])->assertCreated();
        $this->getJson('/api/v1/menu')->assertOk()
            ->assertJsonFragment(['name' => 'پیتزا مارگاریتا']);

        $this->postJson('/api/v1/admin/session/logout')->assertOk()->assertJsonPath('data.authenticated', false);
        $this->getJson('/api/v1/admin/menu')->assertUnauthorized();
    }

    public function test_catalog_rejects_customer_login_and_old_staff_sessions(): void
    {
        $user = User::factory()->create(['phone_verified_at' => now(), 'can_manage_menu' => true]);
        $this->actingAs($user)->getJson('/api/v1/admin/menu')->assertUnauthorized();
        $this->postJson('/api/v1/auth/otp')->assertNotFound();
        $this->postJson('/api/v1/auth/verify')->assertNotFound();
        $this->getJson('/api/v1/auth/me')->assertNotFound();
        $this->postJson('/api/v1/orders')->assertNotFound();
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/admin/session/login', ['password' => 'incorrect-password'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/admin/session/login', ['password' => self::PASSWORD])->assertTooManyRequests();
    }

    public function test_changing_the_password_revokes_the_existing_session(): void
    {
        $this->postJson('/api/v1/admin/session/login', ['password' => self::PASSWORD])->assertOk();
        config(['kishin.staff_password_hash' => password_hash('different-password', PASSWORD_BCRYPT, ['cost' => 4])]);

        $this->getJson('/api/v1/admin/menu')->assertUnauthorized();
    }
}
