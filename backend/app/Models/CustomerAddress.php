<?php

namespace App\Models;

use App\Domains\Ship\Models\ParentModel;
use Database\Factories\CustomerAddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'title', 'address', 'latitude', 'longitude', 'plaque', 'unit',
    'recipient_name', 'recipient_phone', 'delivery_notes',
])]
final class CustomerAddress extends ParentModel
{
    /** @use HasFactory<CustomerAddressFactory> */
    use HasFactory;

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_default' => 'boolean',
        ];
    }
}
