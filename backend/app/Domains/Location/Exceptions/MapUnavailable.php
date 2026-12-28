<?php

namespace App\Domains\Location\Exceptions;

use App\Domains\Ship\Exceptions\ParentDomainException;

final class MapUnavailable extends ParentDomainException
{
    public function __construct()
    {
        parent::__construct(__('location.unavailable'));
    }
}
