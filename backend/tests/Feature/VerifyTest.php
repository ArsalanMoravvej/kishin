<?php

namespace Tests\Feature;

use App\Domains\Auth\Notifications\PhoneVerificationCode;
use App\Models\PhoneVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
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
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE])->assertStatus(202);

        $verification = PhoneVerification::query()->sole();
        $notification = Notification::sent($verification, PhoneVerificationCode::class)->sole();
        $this->assertInstanceOf(PhoneVerificationCode::class, $notification);
        $this->assertSame(1, preg_match('/[0-9]{6}/', $notification->toSms($verification), $matches));
        $this->assertArrayHasKey(0, $matches);
        $payload = ['phone' => self::PHONE, 'code' => ($matches[0] ?? '')];

        $response = $this->postJson(self::ENDPOINT, $payload)->assertOk();
        $user = User::query()->sole();
        $response->assertExactJson([
            'data' => ['id' => $user->id, 'phone' => self::PHONE, 'authenticated' => true, 'is_new_user' => true],
            'message' => __('auth.signed_in'),
        ]);

        $this->assertNotNull($user->phone_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('phone_verifications', 0);
        Auth::logout();

        $this->postJson(self::ENDPOINT, $payload)->assertUnprocessable()
            ->assertJsonPath('errors.code.0', __('auth.code_invalid'));
    }

    public function test_wrong_code_does_not_consume_the_valid_code(): void
    {
        $this->pendingCode();

        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '999999'])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertDatabaseCount('users', 0);

        $this->postJson(self::ENDPOINT, ['phone' => '۰۹۱۲۱۲۳۴۵۶۷', 'code' => '١٢٣۴۵۶'])
            ->assertOk();
    }

    public function test_code_is_invalid_at_the_expiration_time(): void
    {
        $this->freezeTime();
        $this->pendingCode();
        $this->travel(120)->seconds();

        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '123456'])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', __('auth.code_invalid'));
        $this->assertDatabaseCount('users', 0);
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
        $this->pendingCode();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '999999'])
                ->assertUnprocessable();
        }

        $this->postJson(self::ENDPOINT, ['phone' => '۰۹۱۲۱۲۳۴۵۶۷', 'code' => '123456'])
            ->assertStatus(429)->assertJsonPath('message', __('auth.too_many_requests'));
        $this->assertDatabaseCount('users', 0);
    }

    public function test_returning_customer_keeps_their_account_and_verification_time(): void
    {
        $user = User::factory()->create(['phone' => self::PHONE, 'phone_verified_at' => now()->subDay()->startOfDay()]);
        $this->pendingCode();
        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '123456'])
            ->assertOk()->assertJsonPath('data.is_new_user', false)->assertJsonPath('data.id', $user->id);
        $this->assertAuthenticatedAs($user);
        $this->assertSame($user->getRawOriginal('phone_verified_at'), $user->refresh()->getRawOriginal('phone_verified_at'));
        $this->assertDatabaseCount('users', 1);
    }

    private function pendingCode(): void
    {
        PhoneVerification::query()->create([
            'phone' => self::PHONE,
            'code_hash' => Hash::make('123456'),
            'sent_at' => now(),
            'expires_at' => now()->addSeconds(120),
        ]);
    }
}
