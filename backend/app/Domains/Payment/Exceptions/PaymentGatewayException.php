<?php

namespace App\Domains\Payment\Exceptions;

use App\Domains\Ship\Exceptions\ParentDomainException;

final class PaymentGatewayException extends ParentDomainException {}
