<?php

namespace App\Domains\Menu\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

final class MenuProductCollection extends ResourceCollection
{
    /** @var class-string<MenuProductResource> */
    public $collects = MenuProductResource::class;
}
