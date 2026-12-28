<?php

namespace App\Domains\Location\Services;

use App\Domains\Location\Contracts\MapProvider;
use App\Domains\Location\Data\CoordinatesData;
use App\Domains\Location\Exceptions\MapUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class NeshanMapProvider implements MapProvider
{
    public function geocode(string $address): ?CoordinatesData
    {
        $address = trim($address);
        if ($address === '') {
            return null;
        }

        $data = $this->get('geocoding/v1', [
            'json' => json_encode([
                'address' => $address,
                'city' => 'رشت',
                'province' => 'گیلان',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ]);

        if (! is_array($data['items'] ?? null)) {
            throw new MapUnavailable;
        }

        foreach ($data['items'] as $item) {
            $latitude = $item['location']['latitude'] ?? null;
            $longitude = $item['location']['longitude'] ?? null;

            if (is_numeric($latitude) && is_numeric($longitude)
                && abs((float) $latitude) <= 90 && abs((float) $longitude) <= 180) {
                return new CoordinatesData((float) $latitude, (float) $longitude);
            }
        }

        if ($data['items'] !== []) {
            throw new MapUnavailable;
        }

        return null;
    }

    public function reverseGeocode(float $latitude, float $longitude): ?string
    {
        $data = $this->get('v5/reverse', ['lat' => $latitude, 'lng' => $longitude]);
        $address = $data['formatted_address'] ?? null;

        return is_string($address) && filled($address) ? $address : null;
    }

    /**
     * @param  array<string, string|float>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query): array
    {
        $key = config('services.neshan.key');
        if (! is_string($key) || blank($key)) {
            throw new MapUnavailable;
        }

        try {
            $response = Http::acceptJson()
                ->withHeader('Api-Key', $key)
                ->withoutRedirecting()
                ->connectTimeout(3)
                ->timeout(5)
                ->get('https://api.neshan.org/'.$path, $query);
        } catch (ConnectionException) {
            throw new MapUnavailable;
        }

        $data = $response->json();
        if (! $response->successful() || ! is_array($data)) {
            throw new MapUnavailable;
        }

        return $data;
    }
}
