<?php

namespace App\Domains\Location\Http\Resources;

use App\Domains\Location\Data\CoordinatesData;
use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

/** @mixin CoordinatesData */
final class CoordinatesResource extends ParentResource
{
    /** @return array{latitude: float, longitude: float} */
    public function toArray(Request $request): array
    {
        return [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];
    }
}
