<?php

namespace Tests\Feature;

use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Payment\Contracts\PaymentGateway;
use App\Domains\Payment\Data\StartGatewayPaymentData;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Exceptions\PaymentGatewayException;
use App\Domains\Payment\Exceptions\PaymentGatewayUnavailable;
use App\Domains\Payment\Gateways\SandboxPaymentGateway;
use App\Models\Customer;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoMenuSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class SandboxPaymentGatewayTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_sandbox_session_can_be_started_again_without_changing_its_amount_or_expiry(): void
    {
        $gateway = app(PaymentGateway::class);
        $this->assertInstanceOf(SandboxPaymentGateway::class, $gateway);
        $request = $this->payment();

        $session = $gateway->start($request);
        $this->assertSame($request->merchantReference, $session->merchantReference);
        $this->assertSame(280000, $session->amountToman);
        $this->assertSame(PaymentStatus::Pending, $session->status);

        $retried = $gateway->start(new StartGatewayPaymentData(
            $request->merchantReference, $request->amountToman, $request->expiresAt->addHour(),
        ));
        $this->assertSame($session->reference, $retried->reference);
        $this->assertTrue($session->expiresAt->equalTo($retried->expiresAt));
        $this->assertDatabaseCount('sandbox_gateway_payments', 1);

        $this->expectException(PaymentGatewayException::class);
        $gateway->start(new StartGatewayPaymentData($request->merchantReference, 1, $request->expiresAt));
    }

    public function test_failure_and_expiry_cannot_be_changed_into_success(): void
    {
        $this->freezeSecond();
        $sandbox = app(SandboxPaymentGateway::class);
        $failed = $sandbox->start($this->payment());
        $expired = $sandbox->start($this->payment());

        $sandbox->simulate($failed->reference, PaymentStatus::Failed);
        $this->assertSame(PaymentStatus::Failed, $sandbox->simulate($failed->reference, PaymentStatus::Succeeded)->status);

        $this->travel(15)->minutes();
        $session = $sandbox->simulate($expired->reference, PaymentStatus::Succeeded);
        $this->assertSame(PaymentStatus::Expired, $session->status);
        $this->assertNull($session->settledAt);
        $this->assertSame(PaymentStatus::Failed, $sandbox->verify($failed->reference)->status);
    }

    public function test_success_is_verifiable_without_marking_the_order_paid(): void
    {
        $this->seed(DemoMenuSeeder::class);
        $this->actingAs(Customer::factory()->create()->user()->firstOrFail());
        $orderResponse = $this->postJson('/api/v1/orders', [
            'items' => [['slug' => 'pizza', 'quantity' => 1]],
            'accepted_total_toman' => 280000,
        ], ['Idempotency-Key' => (string) Str::uuid()])->assertCreated();
        $order = Order::query()->where('reference', $orderResponse->json('data.reference'))->firstOrFail();
        $attempt = $order->paymentAttempts()->create([
            'reference' => (string) Str::ulid(),
            'gateway' => 'sandbox',
            'amount_toman' => $order->total_toman,
            'status' => PaymentStatus::Pending,
            'expires_at' => CarbonImmutable::now('UTC')->addMinutes(15),
        ]);
        $request = new StartGatewayPaymentData($attempt->reference, $attempt->amount_toman, $attempt->expires_at->toImmutable());
        $gateway = app(SandboxPaymentGateway::class);
        $session = $gateway->start($request);
        $attempt->update(['gateway_reference' => $session->reference]);

        $gateway->simulate($session->reference, PaymentStatus::Succeeded);
        $this->travel(20)->minutes();
        $verified = app(PaymentGateway::class)->verify($session->reference);

        $this->assertSame(PaymentStatus::Succeeded, $verified->status);
        $this->assertSame($attempt->reference, $verified->merchantReference);
        $this->assertSame($attempt->amount_toman, $verified->amountToman);
        $this->assertNotNull($verified->settledAt);
        $this->assertSame($order->id, $attempt->order()->firstOrFail()->id);
        $this->assertSame(PaymentStatus::Pending, $attempt->refresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
    }

    public function test_production_cannot_use_the_sandbox_even_when_configured(): void
    {
        app()->instance('env', 'production');
        config(['payments.gateway' => 'sandbox']);

        $this->expectException(PaymentGatewayUnavailable::class);
        app(PaymentGateway::class);
    }

    private function payment(): StartGatewayPaymentData
    {
        return new StartGatewayPaymentData((string) Str::ulid(), 280000, CarbonImmutable::now('UTC')->addMinutes(15));
    }
}
