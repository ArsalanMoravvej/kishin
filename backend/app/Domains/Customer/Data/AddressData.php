<?php

namespace App\Domains\Customer\Data;

use App\Domains\Ship\Data\ParentData;

final class AddressData extends ParentData
{
    public function __construct(
        public readonly string $title,
        public readonly string $address,
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly ?string $plaque = null,
        public readonly ?string $unit = null,
        public readonly ?string $recipient_name = null,
        public readonly ?string $recipient_phone = null,
        public readonly ?string $delivery_notes = null,
        public readonly bool $is_default = false,
    ) {}
}
