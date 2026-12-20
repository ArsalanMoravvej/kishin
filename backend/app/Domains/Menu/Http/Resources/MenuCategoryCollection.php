<?php

namespace App\Domains\Menu\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

final class MenuCategoryCollection extends ResourceCollection
{
    /** @var class-string<MenuCategoryResource> */
    public $collects = MenuCategoryResource::class;
}
