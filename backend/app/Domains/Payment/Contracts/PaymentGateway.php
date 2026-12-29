<?php

namespace App\Domains\Payment\Contracts;

use App\Domains\Payment\Data\GatewayPaymentData;
use App\Domains\Payment\Data\StartGatewayPaymentData;

interface PaymentGateway
{
    public function start(StartGatewayPaymentData $payment): GatewayPaymentData;

    public function verify(string $reference): GatewayPaymentData;
}
