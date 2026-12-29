<?php

namespace App\Domains\Payment\Exceptions;

use App\Domains\Ship\Exceptions\ParentDomainException;

final class PaymentGatewayUnavailable extends ParentDomainException
{
    public function __construct()
    {
        parent::__construct(__('payment.gateway_unavailable'));
    }
}
