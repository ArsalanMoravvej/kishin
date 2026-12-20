<?php

namespace App\Domains\Auth\Data;

use App\Domains\Ship\Data\ParentData;

final class OtpData extends ParentData
{
    public function __construct(public readonly string $phone) {}
}
