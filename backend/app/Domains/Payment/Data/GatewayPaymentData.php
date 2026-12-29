<?php

namespace App\Domains\Payment\Data;

use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Ship\Data\ParentData;
use Carbon\CarbonImmutable;

final class GatewayPaymentData extends ParentData
{
    public function __construct(
        public readonly string $reference,
        public readonly string $merchantReference,
        public readonly int $amountToman,
        public readonly PaymentStatus $status,
        public readonly CarbonImmutable $expiresAt,
        public readonly ?CarbonImmutable $settledAt = null,
        public readonly ?string $redirectUrl = null,
    ) {}
}
