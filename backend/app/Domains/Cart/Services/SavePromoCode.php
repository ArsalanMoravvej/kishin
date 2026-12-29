<?php

namespace App\Domains\Cart\Services;

use App\Domains\Cart\Data\PromoCodeData;
use App\Models\PromoCode;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SavePromoCode
{
    public function handle(PromoCodeData $data, ?int $id = null): PromoCode
    {
        return DB::transaction(function () use ($data, $id): PromoCode {
            $promo = $id === null ? new PromoCode : PromoCode::query()->lockForUpdate()->find($id);
            abort_if($promo === null, 404, __('cart.promo_missing'));

            $promo->fill($data->except('category_ids', 'product_ids', 'variant_ids', 'starts_at', 'ends_at')->toArray());
            $promo->starts_at = $data->starts_at === null ? null : CarbonImmutable::parse($data->starts_at)->utc();
            $promo->ends_at = $data->ends_at === null ? null : CarbonImmutable::parse($data->ends_at)->utc();
            try {
                $promo->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['code' => __('cart.promo_code_taken')]);
            }

            $promo->categories()->sync($data->category_ids);
            $promo->products()->sync($data->product_ids);
            $promo->variants()->sync($data->variant_ids);

            return $promo->load(['categories:id', 'products:id', 'variants:id']);
        }, attempts: 3);
    }
}
