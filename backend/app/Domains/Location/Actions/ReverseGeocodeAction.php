<?php

namespace App\Domains\Location\Actions;

use App\Domains\Location\Contracts\MapProvider;
use App\Domains\Location\Data\CoordinatesData;
use App\Domains\Ship\Actions\ParentAction;

final class ReverseGeocodeAction extends ParentAction
{
    public function __construct(private readonly MapProvider $map) {}

    public function handle(CoordinatesData $coordinates): ?string
    {
        return $this->map->reverseGeocode($coordinates->latitude, $coordinates->longitude);
    }
}
