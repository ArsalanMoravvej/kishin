<?php

namespace App\Domains\Location\Services;

use App\Domains\Location\Contracts\MapProvider;
use App\Domains\Location\Data\PlaceData;
use App\Domains\Location\Exceptions\MapUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class NeshanMapProvider implements MapProvider
{
    /** @return list<PlaceData> */
    public function search(string $term, float $latitude, float $longitude): array
    {
        $data = $this->get('v1/search', [
            'term' => $term,
            'lat' => $latitude,
            'lng' => $longitude,
        ]);

        if (! is_array($data['items'] ?? null)) {
            throw new MapUnavailable;
        }

        $places = [];
        foreach ($data['items'] as $item) {
            $lat = $item['location']['y'] ?? null;
            $lng = $item['location']['x'] ?? null;
            if (! is_string($item['title'] ?? null) || ! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }

            $places[] = new PlaceData(
                title: $item['title'],
                address: is_string($item['address'] ?? null) ? $item['address'] : null,
                latitude: (float) $lat,
                longitude: (float) $lng,
            );
        }

        return $places;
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
