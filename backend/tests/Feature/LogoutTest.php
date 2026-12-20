<?php

namespace Tests\Feature;

use App\Models\PhoneVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = '/api/v1/auth/logout';

    public function test_logout_invalidates_the_session_and_rotates_the_csrf_token(): void
    {
        $user = User::factory()->create([
            'phone' => '09121234567',
            'phone_verified_at' => now(),
            'password' => null,
        ]);
        PhoneVerification::query()->create([
            'phone' => $user->phone,
            'sent_at' => now(),
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinute(),
        ]);

        $login = $this->postJson('/api/v1/auth/verify', [
            'phone' => $user->phone,
            'code' => '123456',
        ])->assertOk();

        $cookie = $login->getCookie(config('session.cookie'));
        $this->assertNotNull($cookie);
        $this->assertIsString($cookie->getValue());
        $oldToken = csrf_token();

        Auth::forgetGuards();
        $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());
        $this->postJson(self::ENDPOINT)
            ->assertOk()
            ->assertExactJson([
                'data' => ['authenticated' => false],
                'message' => __('auth.signed_out'),
            ]);

        $this->assertGuest();
        $this->assertNotSame($oldToken, csrf_token());
        $this->assertNotSame($cookie->getValue(), session()->getId());

        // Replay the original cookie with a fresh guard.
        Auth::forgetGuards();
        $this->postJson(self::ENDPOINT)->assertUnauthorized();
    }

    public function test_guest_logout_returns_401(): void
    {
        $this->postJson(self::ENDPOINT)
            ->assertUnauthorized()
            ->assertJsonPath('message', __('auth.unauthenticated'));
    }
}
