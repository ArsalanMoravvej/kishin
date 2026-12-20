<?php

namespace App\Domains\Menu\Data;

use App\Domains\Ship\Data\ParentData;

final class CreateMenuProductData extends ParentData
{
    public function __construct(
        public readonly string $name,
        public readonly string $description,
        public readonly int $price_toman,
        public readonly ?string $image_url = null,
        public readonly bool $is_published = false,
        public readonly bool $is_available = true,
    ) {}
}
