<?php

namespace App\Domains\Payment\Gateways;

use App\Domains\Payment\Contracts\PaymentGateway;
use App\Domains\Payment\Data\GatewayPaymentData;
use App\Domains\Payment\Data\StartGatewayPaymentData;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Exceptions\PaymentGatewayException;
use App\Domains\Payment\Exceptions\PaymentGatewayUnavailable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class SandboxPaymentGateway implements PaymentGateway
{
    public function __construct()
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new PaymentGatewayUnavailable;
        }
    }

    public function start(StartGatewayPaymentData $payment): GatewayPaymentData
    {
        if (! Str::isUlid($payment->merchantReference) || $payment->amountToman < 1) {
            throw new InvalidArgumentException('A payment attempt reference and positive amount are required.');
        }

        $merchantReference = strtoupper($payment->merchantReference);
        $reference = 'sandbox_'.$merchantReference;
        DB::table('sandbox_gateway_payments')->insertOrIgnore([
            'reference' => $reference,
            'merchant_reference' => $merchantReference,
            'amount_toman' => $payment->amountToman,
            'status' => PaymentStatus::Pending->value,
            'expires_at' => $payment->expiresAt->utc(),
        ]);

        $session = $this->verify($reference);
        if ($session->amountToman !== $payment->amountToman) {
            throw new PaymentGatewayException(__('payment.sandbox_payment_conflict'));
        }

        return $session;
    }

    public function verify(string $reference): GatewayPaymentData
    {
        $payment = DB::table('sandbox_gateway_payments')->where('reference', $reference)->first();
        if ($payment === null) {
            throw new PaymentGatewayException(__('payment.sandbox_payment_missing'));
        }

        $expiry = CarbonImmutable::parse($payment->expires_at, 'UTC');
        $status = PaymentStatus::from($payment->status);
        if ($status === PaymentStatus::Pending && $expiry->lessThanOrEqualTo(now())) {
            $status = PaymentStatus::Expired;
        }

        return new GatewayPaymentData(
            reference: $payment->reference,
            merchantReference: $payment->merchant_reference,
            amountToman: (int) $payment->amount_toman,
            status: $status,
            expiresAt: $expiry,
            settledAt: $payment->settled_at === null ? null : CarbonImmutable::parse($payment->settled_at, 'UTC'),
        );
    }

    public function simulate(string $reference, PaymentStatus $outcome): GatewayPaymentData
    {
        if (! in_array($outcome, [PaymentStatus::Succeeded, PaymentStatus::Failed], true)) {
            throw new InvalidArgumentException('The sandbox can simulate a successful or failed payment.');
        }

        $now = CarbonImmutable::now('UTC');
        DB::table('sandbox_gateway_payments')
            ->where('reference', $reference)
            ->where('status', PaymentStatus::Pending->value)
            ->where('expires_at', '>', $now)
            ->update(['status' => $outcome->value, 'settled_at' => $now]);

        return $this->verify($reference);
    }
}
