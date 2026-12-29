<?php

namespace App\Domains\Order\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
}
