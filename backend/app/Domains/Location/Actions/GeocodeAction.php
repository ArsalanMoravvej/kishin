<?php

namespace App\Domains\Location\Actions;

use App\Domains\Location\Contracts\MapProvider;
use App\Domains\Location\Data\CoordinatesData;
use App\Domains\Ship\Actions\ParentAction;

final class GeocodeAction extends ParentAction
{
    public function __construct(private readonly MapProvider $map) {}

    public function handle(string $address): ?CoordinatesData
    {
        return $this->map->geocode($address);
    }
}
