<?php

namespace App\Domains\Location\Data;

use App\Domains\Ship\Data\ParentData;

final class CoordinatesData extends ParentData
{
    public function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
    ) {}
}
