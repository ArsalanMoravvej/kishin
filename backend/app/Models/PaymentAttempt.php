<?php

namespace App\Models;

use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Ship\Models\ParentModel;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property PaymentStatus $status
 * @property CarbonInterface $expires_at
 * @property CarbonInterface|null $verified_at
 */
#[Fillable(['reference', 'gateway', 'gateway_reference', 'amount_toman', 'status', 'expires_at', 'verified_at'])]
final class PaymentAttempt extends ParentModel
{
    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount_toman' => 'integer',
            'status' => PaymentStatus::class,
            'expires_at' => 'immutable_datetime',
            'verified_at' => 'immutable_datetime',
        ];
    }
}
