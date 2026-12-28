<?php

namespace App\Domains\Location\Contracts;

use App\Domains\Location\Data\CoordinatesData;

interface MapProvider
{
    public function geocode(string $address): ?CoordinatesData;

    public function reverseGeocode(float $latitude, float $longitude): ?string;
}
