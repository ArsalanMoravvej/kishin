<?php

namespace App\Domains\Location\Data;

use App\Domains\Ship\Data\ParentData;

final class PlaceData extends ParentData
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $address,
        public readonly float $latitude,
        public readonly float $longitude,
    ) {}
}
