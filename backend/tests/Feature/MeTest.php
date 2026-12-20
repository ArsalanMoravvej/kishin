<?php

namespace Tests\Feature;

use App\Models\PhoneVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MeTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = '/api/v1/auth/me';

    public function test_login_cookie_identifies_the_customer_until_logout(): void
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
        $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue());

        Auth::forgetGuards();
        $response = $this->getJson(self::ENDPOINT)->assertOk()->assertExactJson([
            'data' => [
                'id' => $user->id,
                'phone' => $user->phone,
                'verified' => true,
                'can_manage_menu' => false,
            ],
        ]);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $this->postJson('/api/v1/auth/logout')->assertOk();
        Auth::forgetGuards();
        $this->getJson(self::ENDPOINT)->assertUnauthorized();
    }

    public function test_guest_receives_a_localized_unauthorized_response(): void
    {
        $this->getJson(self::ENDPOINT)
            ->assertUnauthorized()
            ->assertJsonPath('message', __('auth.unauthenticated'));
    }
}
