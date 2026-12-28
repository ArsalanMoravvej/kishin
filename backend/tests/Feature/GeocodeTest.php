<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class GeocodeTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = '/api/v1/location/geocode';

    private const INPUT = ['address' => 'رشت، گلسار، خیابان ۱۰۸'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.neshan.key' => 'test']);
        Http::preventStrayRequests();
    }

    public function test_signed_in_user_can_request_a_suggested_pin(): void
    {
        $pin = ['latitude' => 37.303297, 'longitude' => 49.587504];
        Http::fake(['api.neshan.org/geocoding/v1*' => Http::response(['items' => [['location' => $pin]]])]);

        $this->actingAs(User::factory()->create())->postJson(self::URL, self::INPUT)
            ->assertOk()->assertExactJson(['data' => $pin])
            ->assertHeaderContains('Cache-Control', 'no-store');
    }

    public function test_no_match_returns_null(): void
    {
        Http::fake(['*' => Http::response(['items' => []])]);

        $this->actingAs(User::factory()->create())->postJson(self::URL, self::INPUT)
            ->assertOk()->assertExactJson(['data' => null]);
    }

    public function test_outage_returns_a_persian_error(): void
    {
        Http::fake(['*' => Http::response([], 502)]);

        $this->actingAs(User::factory()->create())->postJson(self::URL, self::INPUT)
            ->assertServiceUnavailable()->assertExactJson(['message' => __('location.unavailable')]);
    }

    public function test_guests_and_invalid_addresses_never_reach_the_provider(): void
    {
        Http::fake();
        $this->postJson(self::URL, self::INPUT)->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        foreach ([null, '   ', ['رشت'], str_repeat('ر', 1001)] as $address) {
            $this->postJson(self::URL, ['address' => $address])
                ->assertUnprocessable()->assertJsonValidationErrors('address');
        }
        Http::assertNothingSent();
    }

    public function test_lookup_limit_is_per_account(): void
    {
        Http::fake(['*' => Http::response(['items' => []])]);
        $this->actingAs(User::factory()->create());

        for ($i = 0; $i < 20; $i++) {
            $this->postJson(self::URL, self::INPUT)->assertOk();
        }

        $this->postJson(self::URL, self::INPUT)->assertTooManyRequests();
        Http::assertSentCount(20);
        $this->actingAs(User::factory()->create())->postJson(self::URL, self::INPUT)->assertOk();
    }
}
