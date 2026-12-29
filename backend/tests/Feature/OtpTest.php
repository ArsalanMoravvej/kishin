<?php

namespace Tests\Feature;

use App\Domains\Auth\Notifications\PhoneVerificationCode;
use App\Models\PhoneVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class OtpTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const ENDPOINT = '/api/v1/auth/otp';

    public function test_otp_stores_only_a_hash_without_creating_a_user(): void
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

        $verification = PhoneVerification::query()->sole();
        $this->assertSame('09121234567', $verification->phone);
        $this->assertDatabaseCount('users', 0);
        $this->assertArrayNotHasKey('code_hash', $verification->toArray());
        $this->assertSame(120, $verification->expires_at->getTimestamp() - $verification->sent_at->getTimestamp());

        Notification::assertSentTo($verification, PhoneVerificationCode::class, function (PhoneVerificationCode $notification, array $channels) use ($verification): bool {
            $this->assertSame(['sms'], $channels);
            $this->assertSame(1, preg_match('/[0-9]{6}/', $notification->toSms($verification), $matches));
            $this->assertArrayHasKey(0, $matches);

            return Hash::check(($matches[0] ?? ''), $verification->code_hash);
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
        $verification = PhoneVerification::query()->sole();
        $firstHash = $verification->code_hash;
        Notification::assertSentToOnce($verification, PhoneVerificationCode::class);

        $this->travel(61)->seconds();
        $this->postJson(self::ENDPOINT, ['phone' => '09121234567'])->assertStatus(202);
        Notification::assertSentToTimes($verification, PhoneVerificationCode::class, 2);
        $this->assertNotSame($firstHash, $verification->refresh()->code_hash);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_verified_customer_also_receives_a_code(): void
    {
        Notification::fake();
        $user = User::factory()->create(['phone' => '09121234567', 'phone_verified_at' => now()]);

        $this->postJson(self::ENDPOINT, ['phone' => $user->phone])->assertStatus(202);

        Notification::assertSentToOnce(PhoneVerification::query()->sole(), PhoneVerificationCode::class);
        $this->assertNotNull($user->phone_verified_at);
    }

    public function test_local_sms_delivery_sends_the_sms_body_to_the_mailpit_mailer(): void
    {
        config(['mail.mailers.mailpit' => ['transport' => 'array']]);
        $this->app->instance('env', 'local');
        $verification = new PhoneVerification(['phone' => '09121234567']);
        $notification = new PhoneVerificationCode('123456', 120);

        $verification->notify($notification);

        $transport = Mail::mailer('mailpit')->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $message = $transport->messages()->sole()->getOriginalMessage();
        $this->assertInstanceOf(Email::class, $message);
        $this->assertSame('09121234567@example.test', $message->getTo()[0]->getAddress());
        $this->assertSame($notification->toSms($verification), $message->getTextBody());
    }

    public function test_unconfigured_sms_returns_503_and_clears_the_failed_code(): void
    {
        $this->postJson(self::ENDPOINT, ['phone' => '09121234567'])->assertStatus(503);

        $this->assertDatabaseCount('phone_verifications', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_configured_sms_sends_the_existing_otp_through_sms_ir(): void
    {
        $url = 'https://api.sms.ir/v1/send/verify';
        config(['services.smsir.key' => 'test-key', 'services.smsir.otp_template_id' => '123456']);
        Http::preventStrayRequests();
        Http::fake([$url => Http::response(['status' => 1])]);

        $this->postJson(self::ENDPOINT, ['phone' => '۰۹۱۲۱۲۳۴۵۶۷'])->assertAccepted();

        $verification = PhoneVerification::query()->sole();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->url() === $url
            && $request->method() === 'POST'
            && $request->hasHeader('X-API-KEY', 'test-key')
            && $request['mobile'] === '9121234567'
            && $request['templateId'] === 123456
            && $request['parameters'][0]['name'] === 'Code'
            && Hash::check($request['parameters'][0]['value'], $verification->code_hash));
    }

    public function test_provider_rejection_returns_a_generic_error_and_clears_the_failed_code(): void
    {
        $url = 'https://api.sms.ir/v1/send/verify';
        config(['services.smsir.key' => 'test-key', 'services.smsir.otp_template_id' => '123456']);
        Http::preventStrayRequests();
        Http::fake([$url => Http::response(['status' => 10, 'message' => 'Provider detail'])]);

        $this->postJson(self::ENDPOINT, ['phone' => '09121234567'])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', __('auth.unavailable'));

        Http::assertSentCount(1);
        $this->assertDatabaseCount('phone_verifications', 0);
    }
}
