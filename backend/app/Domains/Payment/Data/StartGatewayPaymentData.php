<?php

namespace App\Domains\Payment\Data;

use App\Domains\Ship\Data\ParentData;
use Carbon\CarbonImmutable;

final class StartGatewayPaymentData extends ParentData
{
    public function __construct(
        public readonly string $merchantReference,
        public readonly int $amountToman,
        public readonly CarbonImmutable $expiresAt,
    ) {}
}
