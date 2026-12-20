<?php

namespace Tests\Feature;

use App\Domains\Auth\Notifications\RegistrationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerifyTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = '/api/v1/auth/verify';

    private const PHONE = '09121234567';

    public function test_registration_code_verifies_the_phone_exactly_once(): void
    {
        Notification::fake();
        $this->postJson('/api/v1/auth/register', ['phone' => self::PHONE])->assertStatus(202);

        $user = User::query()->sole();
        $notification = Notification::sent($user, RegistrationCode::class)->sole();
        $this->assertInstanceOf(RegistrationCode::class, $notification);
        $this->assertSame(1, preg_match('/[0-9]{6}/', $notification->toSms($user), $matches));
        $payload = ['phone' => self::PHONE, 'code' => $matches[0]];

        $this->postJson(self::ENDPOINT, $payload)->assertOk()->assertExactJson([
            'data' => ['phone' => self::PHONE, 'verified' => true],
            'message' => __('auth.phone_verified'),
        ]);

        $user->refresh();
        $this->assertNotNull($user->phone_verified_at);
        $this->assertNull($user->verification_code_hash);
        $this->assertNull($user->verification_code_sent_at);
        $this->assertNull($user->verification_code_expires_at);
        $this->assertGuest();

        $this->postJson(self::ENDPOINT, $payload)->assertUnprocessable()
            ->assertJsonPath('errors.code.0', __('auth.code_invalid'));
    }

    public function test_wrong_code_does_not_consume_the_valid_code(): void
    {
        $user = $this->pendingUser();

        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '999999'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertNull($user->refresh()->phone_verified_at);

        $this->postJson(self::ENDPOINT, ['phone' => '۰۹۱۲۱۲۳۴۵۶۷', 'code' => '١٢٣۴۵۶'])
            ->assertOk();
    }

    public function test_code_is_invalid_at_the_expiration_time(): void
    {
        $this->freezeTime();
        $user = $this->pendingUser();
        $this->travel(120)->seconds();

        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '123456'])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', __('auth.code_invalid'));
        $this->assertNull($user->refresh()->phone_verified_at);
    }

    public function test_invalid_input_and_unknown_numbers_return_422_without_creating_users(): void
    {
        $this->postJson(self::ENDPOINT)->assertUnprocessable()->assertJsonValidationErrors(['phone', 'code']);
        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '12345'])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', __('auth.code_format'));
        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '123456'])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', __('auth.code_invalid'));
        $this->assertDatabaseCount('users', 0);
    }

    public function test_sixth_attempt_returns_429_even_with_different_digits(): void
    {
        $user = $this->pendingUser();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '999999'])
                ->assertUnprocessable();
        }

        $this->postJson(self::ENDPOINT, ['phone' => '۰۹۱۲۱۲۳۴۵۶۷', 'code' => '123456'])
            ->assertStatus(429)->assertJsonPath('message', __('auth.too_many_requests'));
        $this->assertNull($user->refresh()->phone_verified_at);
    }

    private function pendingUser(): User
    {
        return User::factory()->create([
            'phone' => self::PHONE,
            'verification_code_hash' => Hash::make('123456'),
            'verification_code_sent_at' => now(),
            'verification_code_expires_at' => now()->addSeconds(120),
        ]);
    }
}
