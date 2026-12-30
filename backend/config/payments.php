<?php

$gateway = env('PAYMENT_GATEWAY');

return [
    'gateway' => $gateway === '' ? null : $gateway,
];
