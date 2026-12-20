<?php

namespace Tests\Feature;

use App\Domains\Auth\Notifications\RegistrationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = '/api/v1/auth/register';

    public function test_registration_returns_202_and_stores_only_a_hash_on_the_pending_user(): void
    {
        Notification::fake();

        $this->postJson(self::ENDPOINT, ['phone' => '۰۹۱۲۱۲۳۴۵۶۷'])
            ->assertStatus(202)
            ->assertExactJson([
                'data' => [
                    'phone' => '09121234567',
                    'expires_in' => 120,
                    'resend_after' => 60,
                ],
                'message' => __('auth.code_sent'),
            ]);

        $user = User::query()->sole();
        $this->assertSame('09121234567', $user->phone);
        $this->assertNull($user->phone_verified_at);
        $this->assertArrayNotHasKey('verification_code_hash', $user->toArray());
        $this->assertNotNull($user->verification_code_expires_at);
        $this->assertNotNull($user->verification_code_sent_at);
        $this->assertSame(120, $user->verification_code_expires_at->timestamp - $user->verification_code_sent_at->timestamp);

        Notification::assertSentTo($user, RegistrationCode::class, function (RegistrationCode $notification, array $channels) use ($user): bool {
            $this->assertSame(['sms'], $channels);
            $this->assertSame(1, preg_match('/[0-9]{6}/', $notification->toSms($user), $matches));

            return Hash::check($matches[0], $user->verification_code_hash);
        });
        $this->assertGuest();
    }

    public function test_missing_or_invalid_phone_returns_422_without_sending_a_code(): void
    {
        Notification::fake();

        $this->postJson(self::ENDPOINT)
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', __('auth.phone_required'));

        $this->postJson(self::ENDPOINT, ['phone' => '123'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', __('auth.phone_invalid'));

        Notification::assertNothingSent();
    }

    public function test_repeat_request_returns_429_until_the_cooldown_expires(): void
    {
        Notification::fake();

        $this->postJson(self::ENDPOINT, ['phone' => '09121234567'])->assertStatus(202);
        $this->postJson(self::ENDPOINT, ['phone' => '٠٩١٢١٢٣٤٥٦٧'])->assertStatus(429);
        $user = User::query()->sole();
        $firstHash = $user->verification_code_hash;
        Notification::assertSentToOnce($user, RegistrationCode::class);

        $this->travel(61)->seconds();
        $this->postJson(self::ENDPOINT, ['phone' => '09121234567'])->assertStatus(202);
        Notification::assertSentToTimes($user, RegistrationCode::class, 2);
        $this->assertNotSame($firstHash, $user->refresh()->verification_code_hash);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_leaves_a_verified_account_untouched(): void
    {
        Notification::fake();
        $user = User::factory()->create(['phone' => '09121234567', 'phone_verified_at' => now()]);

        $this->postJson(self::ENDPOINT, ['phone' => $user->phone])->assertStatus(202);

        Notification::assertNothingSent();
        $this->assertNull($user->refresh()->verification_code_hash);
        $this->assertNotNull($user->phone_verified_at);
    }

    public function test_local_sms_delivery_sends_the_sms_body_to_the_mailpit_mailer(): void
    {
        config(['mail.mailers.mailpit' => ['transport' => 'array']]);
        $this->app->instance('env', 'local');
        $user = User::factory()->make(['phone' => '09121234567']);
        $notification = new RegistrationCode('123456', 120);

        $user->notify($notification);

        $transport = Mail::mailer('mailpit')->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $message = $transport->messages()->sole()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $message);
        $this->assertSame('09121234567@example.test', $message->getTo()[0]->getAddress());
        $this->assertSame($notification->toSms($user), $message->getTextBody());
    }

    public function test_unconfigured_sms_returns_503_and_clears_the_failed_code(): void
    {
        $this->postJson(self::ENDPOINT, ['phone' => '09121234567'])->assertStatus(503);

        $user = User::query()->sole();
        $this->assertNull($user->verification_code_hash);
        $this->assertNull($user->verification_code_expires_at);
        $this->assertNull($user->verification_code_sent_at);
    }
}
