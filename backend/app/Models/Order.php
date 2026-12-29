<?php

namespace App\Models;

use App\Domains\Order\Enums\OrderStatus;
use App\Domains\Ship\Models\ParentModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property OrderStatus $status */
#[Fillable([
    'user_id', 'reference', 'idempotency_key', 'request_fingerprint', 'status', 'fulfillment',
    'contact_first_name', 'contact_last_name', 'contact_phone', 'subtotal_before_discounts_toman',
    'sale_discount_toman', 'promo_code', 'promo_discount_toman', 'total_toman',
])]
final class Order extends ParentModel
{
    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /** @return HasMany<PaymentAttempt, $this> */
    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal_before_discounts_toman' => 'integer',
            'sale_discount_toman' => 'integer',
            'promo_discount_toman' => 'integer',
            'total_toman' => 'integer',
        ];
    }
}
