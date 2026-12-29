<?php

namespace App\Domains\Order\Actions;

use App\Domains\Checkout\Actions\ReviewPickupCheckoutAction;
use App\Domains\Order\Data\CreatePickupOrderData;
use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreatePickupOrderAction extends ParentAction
{
    public function __construct(private readonly ReviewPickupCheckoutAction $reviewPickup) {}

    /** @return array{order: Order, created: bool}|array{review: array<string, mixed>} */
    public function handle(User $user, CreatePickupOrderData $data): array
    {
        $fingerprint = $this->fingerprint($data);

        return DB::transaction(function () use ($user, $data, $fingerprint): array {
            $customerAccount = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_if($customerAccount->phone_verified_at === null || blank($customerAccount->phone), 403, __('checkout.verify_phone'));

            $existing = Order::query()->where('user_id', $user->id)
                ->where('idempotency_key', $data->idempotencyKey)->first();
            if ($existing !== null) {
                abort_if($existing->request_fingerprint !== $fingerprint, 409, __('order.request_key_conflict'));

                return ['order' => $existing->load('items'), 'created' => false];
            }

            $review = $this->reviewPickup->handle($customerAccount, $data->cart, $data->acceptedTotal);
            $profile = $customerAccount->customer;
            if (! $review['can_continue'] || $profile === null) {
                return ['review' => $review];
            }

            $quote = $review['cart'];
            $order = Order::query()->create([
                'user_id' => $customerAccount->id,
                'reference' => (string) Str::ulid(),
                'idempotency_key' => $data->idempotencyKey,
                'request_fingerprint' => $fingerprint,
                'status' => OrderStatus::PendingPayment,
                'fulfillment' => 'pickup',
                'contact_first_name' => $profile->first_name,
                'contact_last_name' => $profile->last_name,
                'contact_phone' => $customerAccount->phone,
                'subtotal_before_discounts_toman' => $quote['subtotal_before_discounts_toman'],
                'sale_discount_toman' => $quote['sale_discount_toman'],
                'promo_code' => $quote['promo']['code'] ?? null,
                'promo_discount_toman' => $quote['promo']['discount_toman'] ?? 0,
                'total_toman' => $quote['total_toman'],
            ]);

            foreach ($quote['items'] as $item) {
                $order->items()->create(Arr::only($item, [
                    'slug', 'name', 'variant_id', 'variant_name', 'quantity', 'extras',
                    'unit_price_toman', 'extras_price_toman', 'sale_discount_toman', 'total_price_toman',
                ]));
            }

            return ['order' => $order->load('items'), 'created' => true];
        }, attempts: 3);
    }

    private function fingerprint(CreatePickupOrderData $data): string
    {
        $lines = [];
        foreach ($data->cart->items as $item) {
            $extras = $item->extra_ids;
            sort($extras, SORT_NUMERIC);
            $lines[] = json_encode([$item->slug, $item->variant_id, $extras, $item->quantity], JSON_THROW_ON_ERROR);
        }
        sort($lines, SORT_STRING);

        return hash('sha256', json_encode([
            $data->acceptedTotal,
            strtoupper($data->cart->promo_code ?? ''),
            $lines,
        ], JSON_THROW_ON_ERROR));
    }
}
