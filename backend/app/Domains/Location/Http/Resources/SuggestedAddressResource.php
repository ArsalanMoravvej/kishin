<?php

namespace App\Domains\Location\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

final class SuggestedAddressResource extends ParentResource
{
    /** @return array{address: string} */
    public function toArray(Request $request): array
    {
        return ['address' => $this->resource];
    }
}
