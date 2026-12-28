<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Cart\Data\CartData;
use App\Domains\Cart\Data\CartItemData;
use App\Domains\Menu\Enums\MenuSaleType;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuCategory;
use App\Models\MenuProduct;
use App\Models\User;

/**
 * @phpstan-import-type PromoQuote from QuotePromoCodeAction
 *
 * @phpstan-type CartIssue array{code: string, message: string, extra_id?: int}
 * @phpstan-type CartLine array{slug: string, quantity: int, variant_id: int|null, extra_ids: list<int>, name: string|null, variant_name: string|null, unit_price_toman: int|null, extras_price_toman: int, sale_discount_toman: int, subtotal_before_discounts_toman: int, total_price_toman: int, status: string, issues: list<CartIssue>}
 */
final class ValidateCartAction extends ParentAction
{
    public function __construct(private readonly QuotePromoCodeAction $quotePromoCode) {}

    /**
     * @return array{items: list<CartLine>, subtotal_before_discounts_toman: int, sale_discount_toman: int, subtotal_toman: int, promo: PromoQuote|null, total_toman: int, maximum_quantity: int, minimum_order_toman: int, issues: list<CartIssue>, can_checkout: bool}
     */
    public function handle(CartData $cart, ?User $user = null): array
    {
        $slugs = array_unique(array_map(fn (CartItemData $item) => $item->slug, $cart->items));
        $products = MenuProduct::query()
            ->whereIn('slug', $slugs)
            ->where('is_published', true)
            ->whereIn('menu_category_id', MenuCategory::query()->select('id')->where('is_published', true))
            ->with(['variants', 'extras'])
            ->get()
            ->keyBy('slug');

        $items = array_map(fn (CartItemData $item): array => $this->price($item, $products->get($item->slug)), $cart->items);

        $subtotalBeforeDiscounts = array_sum(array_column($items, 'subtotal_before_discounts_toman'));
        $maximumQuantity = (int) config('cart.maximum_quantity');
        $minimumOrder = (int) config('cart.minimum_order_toman');
        $issues = [];

        if ($maximumQuantity > 0 && array_sum(array_column($items, 'quantity')) > $maximumQuantity) {
            $issues[] = $this->issue('maximum_quantity');
        }
        if ($items !== [] && $subtotalBeforeDiscounts < $minimumOrder) {
            $issues[] = $this->issue('minimum_order');
        }

        $subtotal = array_sum(array_column($items, 'total_price_toman'));
        $promo = $cart->promo_code === null ? null : $this->quotePromoCode->handle($cart->promo_code, $items, $products, $user);

        return [
            'items' => $items,
            'subtotal_before_discounts_toman' => $subtotalBeforeDiscounts,
            'sale_discount_toman' => array_sum(array_column($items, 'sale_discount_toman')),
            'subtotal_toman' => $subtotal,
            'promo' => $promo,
            'total_toman' => $subtotal - ($promo['discount_toman'] ?? 0),
            'maximum_quantity' => $maximumQuantity,
            'minimum_order_toman' => $minimumOrder,
            'issues' => $issues,
            'can_checkout' => $items !== [] && $issues === []
                && ($promo === null || in_array($promo['status'], ['applied', 'preview'], true))
                && ! array_any($items, fn (array $item): bool => $item['status'] !== 'available'),
        ];
    }

    /** @return CartLine */
    private function price(CartItemData $item, ?MenuProduct $product): array
    {
        $issues = [];
        $variant = $item->variant_id === null ? null : $product?->variants->find($item->variant_id);
        $extrasPrice = 0;

        if ($product === null) {
            $issues[] = $this->issue('product_removed');
        } else {
            if (! $product->is_available) {
                $issues[] = $this->issue('product_unavailable');
            }
            if ($item->variant_id === null && $product->variants->isNotEmpty()) {
                $issues[] = $this->issue('variant_required');
            }
            if ($item->variant_id !== null && ($variant === null || ! $variant->is_available)) {
                $issues[] = $this->issue('variant_unavailable');
            }

            foreach ($item->extra_ids as $id) {
                $extra = $product->extras->find($id);
                if ($extra === null || ! $extra->is_available) {
                    $issues[] = $this->issue('extra_unavailable') + ['extra_id' => $id];

                    continue;
                }

                $extrasPrice += $extra->price_toman;
            }
        }

        $selection = $variant ?? $product;
        $price = $issues === [] ? $selection?->price_toman : null;
        $discount = $price === null
            ? 0
            : $this->saleDiscount($price, $selection->sale_type, $selection->sale_amount);
        $subtotal = $price === null ? 0 : ($price + $extrasPrice) * $item->quantity;

        return [
            'slug' => $item->slug,
            'quantity' => $item->quantity,
            'variant_id' => $item->variant_id,
            'extra_ids' => $item->extra_ids,
            'name' => $product?->name,
            'variant_name' => $variant?->name,
            'unit_price_toman' => $price,
            'extras_price_toman' => $price === null ? 0 : $extrasPrice,
            'sale_discount_toman' => $discount * $item->quantity,
            'subtotal_before_discounts_toman' => $subtotal,
            'total_price_toman' => $subtotal - $discount * $item->quantity,
            'status' => $product === null ? 'removed' : ($issues === [] ? 'available' : 'unavailable'),
            'issues' => $issues,
        ];
    }

    private function saleDiscount(int $price, ?MenuSaleType $type, ?int $amount): int
    {
        if ($type === null || $amount === null || ! $type->accepts($amount, $price)) {
            return 0;
        }

        return match ($type) {
            MenuSaleType::FixedPrice => $price - $amount,
            MenuSaleType::Percentage => intdiv($price * $amount, 100),
        };
    }

    /** @return array{code: string, message: string} */
    private function issue(string $code): array
    {
        return ['code' => $code, 'message' => __('cart.'.$code)];
    }
}
