<?php

namespace App\Domains\Order\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\Order;
use Illuminate\Http\Request;

/** @mixin Order */
final class OrderResource extends ParentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'status' => $this->status->value,
            'fulfillment' => $this->fulfillment,
            'contact' => [
                'first_name' => $this->contact_first_name,
                'last_name' => $this->contact_last_name,
                'phone' => $this->contact_phone,
            ],
            'subtotal_before_discounts_toman' => $this->subtotal_before_discounts_toman,
            'sale_discount_toman' => $this->sale_discount_toman,
            'promo_code' => $this->promo_code,
            'promo_discount_toman' => $this->promo_discount_toman,
            'total_toman' => $this->total_toman,
            'items' => OrderItemResource::collection($this->items),
        ];
    }
}
