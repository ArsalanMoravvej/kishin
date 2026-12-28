<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Cart\Enums\PromoDiscountType;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\MenuProduct;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-import-type CartLine from ValidateCartAction
 *
 * @phpstan-type PromoQuote array{code: string, status: string, discount_toman: int, message: string}
 */
final class QuotePromoCodeAction extends ParentAction
{
    /**
     * @param  list<CartLine>  $items
     * @param  Collection<string, MenuProduct>  $products
     * @return PromoQuote
     */
    public function handle(string $code, array $items, Collection $products, ?User $user): array
    {
        $code = strtoupper($code);
        $promo = PromoCode::query()->where('code', $code)->first();
        $now = now();

        if ($promo === null || ! $promo->is_active || $promo->amount < 1
            || ($promo->discount_type === PromoDiscountType::Percentage && $promo->amount > 100)
            || $promo->starts_at?->isAfter($now) || $promo->ends_at?->lessThanOrEqualTo($now)) {
            return $this->result($code, 'inactive');
        }

        $eligible = $this->eligibleSubtotal($promo, $items, $products);
        if ($eligible === 0) {
            return $this->result($code, 'not_eligible');
        }

        if ($promo->redemption_limit !== null || $promo->customer_limit !== null) {
            $activeUses = DB::table('promo_code_redemptions')->where('promo_code_id', $promo->id)
                ->whereNull('released_at')
                ->where(fn ($query) => $query->whereNotNull('redeemed_at')->orWhere('expires_at', '>', $now));

            if ($promo->redemption_limit !== null && (clone $activeUses)->count() >= $promo->redemption_limit) {
                return $this->result($code, 'limit_reached');
            }

            if ($user !== null && $promo->customer_limit !== null
                && $activeUses->where('user_id', $user->id)->count() >= $promo->customer_limit) {
                return $this->result($code, 'customer_limit_reached');
            }
        }

        $discount = match ($promo->discount_type) {
            PromoDiscountType::Percentage => intdiv($eligible * $promo->amount, 100),
            PromoDiscountType::FixedAmount => min($eligible, $promo->amount),
        };

        return $this->result($code, $user === null && $promo->customer_limit !== null ? 'preview' : 'applied', $discount);
    }

    /**
     * @param  list<CartLine>  $items
     * @param  Collection<string, MenuProduct>  $products
     */
    private function eligibleSubtotal(PromoCode $promo, array $items, Collection $products): int
    {
        $categories = $promo->applies_to_all ? [] : array_map('intval', $promo->categories()->allRelatedIds()->all());
        $productIds = $promo->applies_to_all ? [] : array_map('intval', $promo->products()->allRelatedIds()->all());
        $variants = $promo->applies_to_all ? [] : array_map('intval', $promo->variants()->allRelatedIds()->all());
        $subtotal = 0;

        foreach ($items as $item) {
            if ($item['status'] !== 'available') {
                continue;
            }

            $product = $products->get($item['slug']);
            if ($product !== null && ($promo->applies_to_all
                || in_array((int) $product->menu_category_id, $categories, true)
                || in_array($product->id, $productIds, true)
                || ($item['variant_id'] !== null && in_array($item['variant_id'], $variants, true)))) {
                $subtotal += $item['total_price_toman'] - $item['extras_price_toman'] * $item['quantity'];
            }
        }

        return $subtotal;
    }

    /** @return PromoQuote */
    private function result(string $code, string $status, int $discount = 0): array
    {
        return [
            'code' => $code,
            'status' => $status,
            'discount_toman' => $discount,
            'message' => __('cart.promo_'.$status),
        ];
    }
}
