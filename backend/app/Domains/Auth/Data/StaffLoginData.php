<?php

namespace App\Domains\Auth\Data;

use App\Domains\Ship\Data\ParentData;

final class StaffLoginData extends ParentData
{
    public function __construct(#[\SensitiveParameter] public readonly string $password) {}
}
