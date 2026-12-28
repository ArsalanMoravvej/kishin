<?php

namespace App\Domains\Customer\Data;

use App\Domains\Ship\Data\ParentData;

final class UpdateProfileData extends ParentData
{
    public function __construct(
        public readonly string $first_name,
        public readonly string $last_name,
    ) {}
}
