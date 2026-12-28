<?php

namespace App\Domains\Customer\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;

/** @mixin CustomerAddress */
final class AddressResource extends ParentResource
{
    /** @return array<string, int|float|string|bool|null> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'address' => $this->address,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'plaque' => $this->plaque,
            'unit' => $this->unit,
            'recipient_name' => $this->recipient_name,
            'recipient_phone' => $this->recipient_phone,
            'delivery_notes' => $this->delivery_notes,
            'is_default' => $this->is_default,
        ];
    }
}
