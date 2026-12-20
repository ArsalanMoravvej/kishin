<?php

namespace Tests\Feature;

use App\Domains\Auth\Notifications\LoginCode;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = '/api/v1/auth/login';

    private const PHONE = '09121234567';

    public function test_verified_customer_can_sign_in_once_with_the_sms_code(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'phone' => self::PHONE,
            'phone_verified_at' => now(),
            'password' => null,
        ]);

        $this->postJson(self::ENDPOINT, ['phone' => '۰۹۱۲۱۲۳۴۵۶۷'])
            ->assertStatus(202)
            ->assertJsonPath('data.authenticated', false)
            ->assertJsonMissingPath('data.code');
        $this->assertGuest();

        $notification = Notification::sent($user, LoginCode::class)->sole();
        $this->assertInstanceOf(LoginCode::class, $notification);
        $this->assertSame(1, preg_match('/[0-9]{6}/', $notification->toSms($user), $matches));
        $credentials = ['phone' => self::PHONE, 'code' => $matches[0]];
        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE])->assertStatus(429);
        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '000000'])
            ->assertUnprocessable();
        $this->assertGuest();

        $this->postJson(self::ENDPOINT, $credentials)
            ->assertOk()
            ->assertCookie(config('session.cookie'))
            ->assertExactJson([
                'data' => ['phone' => self::PHONE, 'authenticated' => true],
                'message' => __('auth.signed_in'),
            ]);
        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->refresh()->verification_code_hash);

        Auth::logout();
        $this->postJson(self::ENDPOINT, $credentials)->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_unverified_and_unknown_phones_receive_no_login_codes(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'phone' => self::PHONE,
            'verification_code_hash' => Hash::make('123456'),
            'verification_code_expires_at' => now()->addMinute(),
        ]);

        foreach ([self::PHONE, '09129999999'] as $phone) {
            $this->postJson(self::ENDPOINT, ['phone' => $phone])->assertStatus(202);
            $this->postJson(self::ENDPOINT, ['phone' => $phone, 'code' => '123456'])
                ->assertUnprocessable()->assertJsonValidationErrors('code');
        }

        Notification::assertNothingSent();
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->assertNotNull($user->refresh()->verification_code_hash);
    }

    public function test_expired_login_code_is_rejected(): void
    {
        User::factory()->create([
            'phone' => self::PHONE,
            'phone_verified_at' => now(),
            'verification_code_hash' => Hash::make('123456'),
            'verification_code_expires_at' => now()->subSecond(),
        ]);

        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => '123456'])
            ->assertUnprocessable()->assertJsonPath('errors.code.0', __('auth.code_invalid'));
        $this->assertGuest();
    }

    public function test_invalid_credentials_do_not_send_a_code(): void
    {
        Notification::fake();
        $this->postJson(self::ENDPOINT, ['phone' => '123'])->assertUnprocessable();
        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'code' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson(self::ENDPOINT, ['phone' => self::PHONE, 'password' => 'example'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        Notification::assertNothingSent();
    }
}
