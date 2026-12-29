<?php

namespace App\Domains\Order\Http\Resources;

use App\Domains\Ship\Http\Resources\ParentResource;
use App\Models\OrderItem;
use Illuminate\Http\Request;

/** @mixin OrderItem */
final class OrderItemResource extends ParentResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'variant_id' => $this->variant_id,
            'variant_name' => $this->variant_name,
            'quantity' => $this->quantity,
            'extras' => $this->extras,
            'unit_price_toman' => $this->unit_price_toman,
            'extras_price_toman' => $this->extras_price_toman,
            'sale_discount_toman' => $this->sale_discount_toman,
            'total_price_toman' => $this->total_price_toman,
        ];
    }
}
