<?php

namespace App\Domains\Location\Contracts;

use App\Domains\Location\Data\PlaceData;

interface MapProvider
{
    /** @return list<PlaceData> */
    public function search(string $term, float $latitude, float $longitude): array;

    public function reverseGeocode(float $latitude, float $longitude): ?string;
}
