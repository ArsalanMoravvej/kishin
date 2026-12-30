<?php

namespace App\Domains\Auth\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

final class StaffSessionResource extends ParentResource
{
    /** @return array{authenticated: bool} */
    public function toArray(Request $request): array
    {
        return ['authenticated' => $this->resource === true];
    }
}
