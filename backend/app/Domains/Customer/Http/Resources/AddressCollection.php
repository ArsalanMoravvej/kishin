<?php

namespace App\Domains\Customer\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

final class AddressCollection extends ResourceCollection
{
    /** @var class-string<AddressResource> */
    public $collects = AddressResource::class;
}
