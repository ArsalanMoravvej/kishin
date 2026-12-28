<?php

namespace App\Domains\Menu\Actions;

use App\Domains\Menu\Data\MenuPricingData;
use App\Domains\Menu\Enums\MenuSaleType;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuProduct;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateMenuProductPricingAction extends ParentAction
{
    public function handle(string $productSlug, MenuPricingData $data): MenuProduct
    {
        return DB::transaction(function () use ($productSlug, $data): MenuProduct {
            $product = MenuProduct::query()->where('slug', $productSlug)->lockForUpdate()->first();
            abort_if($product === null, 404, __('menu.product_missing'));

            $this->validateSale($data->sale_type, $data->sale_amount, $product->price_toman, 'sale_amount');
            $product->update(['sale_type' => $data->sale_type, 'sale_amount' => $data->sale_amount]);

            $variants = $product->variants()->get()->keyBy('id');
            $retainedVariants = [];
            foreach ($data->variants as $index => $option) {
                $this->validateSale($option->sale_type, $option->sale_amount, $option->price_toman, "variants.$index.sale_amount");
                $variant = $option->id === null ? $product->variants()->make() : $variants->get($option->id);
                if ($variant === null) {
                    throw ValidationException::withMessages(["variants.$index.id" => __('menu.pricing_option_missing')]);
                }
                $variant->fill($option->except('id')->toArray())->save();
                $retainedVariants[] = $variant->id;
            }
            $product->variants()->whereNotIn('id', $retainedVariants)->delete();

            $extras = $product->extras()->get()->keyBy('id');
            $retainedExtras = [];
            foreach ($data->extras as $index => $option) {
                $extra = $option->id === null ? $product->extras()->make() : $extras->get($option->id);
                if ($extra === null) {
                    throw ValidationException::withMessages(["extras.$index.id" => __('menu.pricing_option_missing')]);
                }
                $extra->fill($option->only('name', 'price_toman', 'is_available')->toArray())->save();
                $retainedExtras[] = $extra->id;
            }
            $product->extras()->whereNotIn('id', $retainedExtras)->delete();

            return $product->load(['variants', 'extras']);
        }, attempts: 3);
    }

    private function validateSale(?MenuSaleType $type, ?int $amount, int $price, string $field): void
    {
        if ($type !== null && ! $type->accepts($amount, $price)) {
            throw ValidationException::withMessages([$field => __('menu.sale_invalid')]);
        }
    }
}
