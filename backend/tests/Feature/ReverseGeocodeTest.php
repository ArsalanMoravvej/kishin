<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ReverseGeocodeTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const URL = '/api/v1/location/reverse-geocode';

    private const PIN = ['latitude' => 37.2808, 'longitude' => 49.5832];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.neshan.key' => 'test']);
        Http::preventStrayRequests();
    }

    public function test_returns_only_the_suggested_address_for_the_selected_pin(): void
    {
        $address = 'رشت، شریعتی، اقتصاد';
        Http::fake([
            'api.neshan.org/v5/reverse?lat=37.2808&lng=49.5832' => Http::response(['formatted_address' => $address]),
        ]);

        $this->actingAs(User::factory()->create())->postJson(self::URL, self::PIN)
            ->assertOk()->assertExactJson(['data' => ['address' => $address]])
            ->assertHeaderContains('Cache-Control', 'no-store');
    }

    public function test_no_address_returns_null(): void
    {
        Http::fake(['*' => Http::response(['formatted_address' => ''])]);

        $this->actingAs(User::factory()->create())->postJson(self::URL, self::PIN)
            ->assertOk()->assertExactJson(['data' => null]);
    }

    public function test_provider_failure_returns_a_localized_error(): void
    {
        Http::fake(['*' => Http::response([], 502)]);

        $this->actingAs(User::factory()->create())->postJson(self::URL, self::PIN)
            ->assertServiceUnavailable()->assertExactJson(['message' => __('location.unavailable')]);
    }

    public function test_guests_and_invalid_pins_never_reach_the_provider(): void
    {
        Http::fake();
        $this->postJson(self::URL, self::PIN)->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        foreach ([[], ['latitude' => 'abc', 'longitude' => []], ['latitude' => -91, 'longitude' => 181], ['latitude' => 91, 'longitude' => -181]] as $pin) {
            $this->postJson(self::URL, $pin)->assertUnprocessable()
                ->assertJsonPath('errors.latitude.0', __('customer.invalid_location'))
                ->assertJsonPath('errors.longitude.0', __('customer.invalid_location'));
        }
        Http::assertNothingSent();
    }

    public function test_forward_and_reverse_lookups_share_the_account_limit(): void
    {
        Http::fake(['*' => Http::response(['items' => []])]);
        $this->actingAs(User::factory()->create());

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/location/geocode', ['address' => 'رشت'])->assertOk();
        }

        $this->postJson(self::URL, self::PIN)->assertTooManyRequests();
        Http::assertSentCount(20);
    }
}
