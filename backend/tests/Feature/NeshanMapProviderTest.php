<?php

namespace Tests\Feature;

use App\Domains\Location\Contracts\MapProvider;
use App\Domains\Location\Exceptions\MapUnavailable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class NeshanMapProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.neshan.key' => 'fake-service-key']);
        Http::preventStrayRequests();
    }

    public function test_geocoding_limits_the_lookup_to_rasht_and_returns_the_first_match(): void
    {
        Http::fake(['api.neshan.org/geocoding/v1*' => Http::response(['items' => [
            ['location' => ['latitude' => 37.28, 'longitude' => 49.58]],
            ['location' => ['latitude' => 37.29, 'longitude' => 49.59]],
        ]])]);

        $point = app(MapProvider::class)->geocode('گلسار، خیابان ۱۰۸');

        $this->assertNotNull($point);
        $this->assertSame(37.28, $point->latitude);
        $this->assertSame(49.58, $point->longitude);
        Http::assertSent(function (Request $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return $request->hasHeader('Api-Key', 'fake-service-key')
                && $request->method() === 'GET'
                && parse_url($request->url(), PHP_URL_PATH) === '/geocoding/v1'
                && json_decode($query['json'], true) === [
                    'address' => 'گلسار، خیابان ۱۰۸',
                    'city' => 'رشت',
                    'province' => 'گیلان',
                ];
        });
    }

    public function test_empty_address_skips_the_provider(): void
    {
        Http::fake();

        $this->assertNull(app(MapProvider::class)->geocode('   '));
        Http::assertNothingSent();
    }

    public function test_no_matches_return_null(): void
    {
        Http::fake(['*' => Http::response(['items' => []])]);

        $this->assertNull(app(MapProvider::class)->geocode('نشانی ناشناخته'));
    }

    /** @return iterable<string, array{int, array<string, mixed>}> */
    public static function failures(): iterable
    {
        yield 'permission denied' => [485, ['message' => 'Api Key services not match.']];
        yield 'missing results' => [200, ['error' => 'invalid']];
        yield 'invalid coordinates' => [200, ['items' => [['location' => ['latitude' => 100, 'longitude' => 49]]]]];
    }

    /** @param array<string, mixed> $body */
    #[DataProvider('failures')]
    public function test_provider_errors_are_distinct_from_no_matches(int $status, array $body): void
    {
        Http::fake(['*' => Http::response($body, $status)]);

        $this->expectException(MapUnavailable::class);
        app(MapProvider::class)->geocode('گلسار');
    }

    public function test_reverse_geocoding_returns_the_formatted_address(): void
    {
        Http::fake(['api.neshan.org/v5/reverse*' => Http::response(['formatted_address' => 'رشت، شریعتی، اقتصاد'])]);

        $this->assertSame('رشت، شریعتی، اقتصاد', app(MapProvider::class)->reverseGeocode(37.2808, 49.5832));
    }
}
