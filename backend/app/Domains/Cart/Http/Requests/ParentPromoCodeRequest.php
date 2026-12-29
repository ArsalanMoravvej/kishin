<?php

namespace App\Domains\Cart\Http\Requests;

use App\Domains\Auth\Support\Digits;
use App\Domains\Cart\Enums\PromoDiscountType;
use App\Domains\Ship\Http\Requests\ParentRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;

abstract class ParentPromoCodeRequest extends ParentRequest
{
    public function authorize(): bool
    {
        abort_if($this->user() === null, 401, __('auth.unauthenticated'));

        Gate::authorize('manage-menu');

        return true;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');
        $this->merge([
            'code' => is_string($code) ? strtoupper(trim($code)) : $code,
            'amount' => Digits::normalize($this->input('amount')),
            'redemption_limit' => Digits::normalize($this->input('redemption_limit')),
            'customer_limit' => Digits::normalize($this->input('customer_limit')),
        ]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'code' => ['bail', 'required', 'string', 'max:40', 'regex:/\A[A-Z0-9][A-Z0-9_-]*\z/', $this->uniqueCode()],
            'discount_type' => ['required', Rule::enum(PromoDiscountType::class)],
            'amount' => ['required', 'integer', 'min:1', $this->input('discount_type') === 'percentage' ? 'max:100' : 'max:2147483647'],
            'applies_to_all' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i:sP'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i:sP', Rule::when($this->filled('starts_at'), 'after:starts_at')],
            'redemption_limit' => ['nullable', 'integer', 'between:1,2147483647'],
            'customer_limit' => ['nullable', 'integer', 'between:1,2147483647'],
            'category_ids' => ['present', 'array', 'list', 'max:100'],
            'category_ids.*' => ['bail', 'integer:strict', 'min:1', 'distinct', 'exists:menu_categories,id'],
            'product_ids' => ['present', 'array', 'list', 'max:100'],
            'product_ids.*' => ['bail', 'integer:strict', 'min:1', 'distinct', 'exists:menu_products,id'],
            'variant_ids' => ['present', 'array', 'list', 'max:100'],
            'variant_ids.*' => ['bail', 'integer:strict', 'min:1', 'distinct', 'exists:menu_product_variants,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $hasTargets = $this->input('category_ids') !== [] || $this->input('product_ids') !== [] || $this->input('variant_ids') !== [];
            if ($this->boolean('applies_to_all') === $hasTargets) {
                $validator->errors()->add('applies_to_all', __('cart.promo_scope_invalid'));
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.unique' => __('cart.promo_code_taken'),
            'code.*' => __('cart.promo_invalid'),
            'discount_type.*' => __('cart.promo_amount_invalid'),
            'amount.*' => __('cart.promo_amount_invalid'),
            'applies_to_all.*' => __('cart.promo_scope_invalid'),
            'is_active.*' => __('cart.promo_state_invalid'),
            'starts_at.*' => __('cart.promo_dates_invalid'),
            'ends_at.*' => __('cart.promo_dates_invalid'),
            'redemption_limit.*' => __('cart.promo_limits_invalid'),
            'customer_limit.*' => __('cart.promo_limits_invalid'),
            'category_ids.*' => __('cart.promo_scope_invalid'),
            'product_ids.*' => __('cart.promo_scope_invalid'),
            'variant_ids.*' => __('cart.promo_scope_invalid'),
        ];
    }

    abstract protected function uniqueCode(): Unique;
}
