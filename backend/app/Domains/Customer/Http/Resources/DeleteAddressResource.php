<?php

namespace App\Domains\Customer\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

final class DeleteAddressResource extends ParentResource
{
    /** @return array{id: int} */
    public function toArray(Request $request): array
    {
        return ['id' => $this->resource];
    }

    /** @return array{message: string} */
    public function with(Request $request): array
    {
        return ['message' => __('customer.address_deleted')];
    }
}
