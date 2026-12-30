<?php

namespace App\Domains\Menu\Data;

use App\Domains\Ship\Data\ParentData;

final class CreateMenuCategoryData extends ParentData
{
    public function __construct(public readonly string $name) {}
}
