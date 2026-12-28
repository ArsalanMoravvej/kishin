<?php

namespace App\Domains\Menu\Http\Requests;

use App\Domains\Auth\Support\Digits;
use App\Domains\Menu\Enums\MenuSaleType;
use App\Domains\Ship\Http\Requests\ParentRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

final class UpdateMenuProductPricingRequest extends ParentRequest
{
    public function authorize(): bool
    {
        abort_if($this->user() === null, 401, __('auth.unauthenticated'));

        Gate::authorize('manage-menu');

        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = ['sale_amount' => Digits::normalize($this->input('sale_amount'))];

        foreach (['variants', 'extras'] as $group) {
            $options = $this->input($group);
            if (! is_array($options)) {
                continue;
            }

            foreach ($options as &$option) {
                if (! is_array($option)) {
                    continue;
                }

                foreach (['price_toman', 'sale_amount'] as $field) {
                    if (array_key_exists($field, $option)) {
                        $option[$field] = Digits::normalize($option[$field]);
                    }
                }
            }

            $normalized[$group] = $options;
        }

        $this->merge($normalized);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $rules = [
            'sale_type' => ['present', 'nullable', 'required_with:sale_amount', Rule::enum(MenuSaleType::class)],
            'sale_amount' => ['nullable', 'required_with:sale_type', 'integer', 'between:0,2147483647'],
            'variants.*' => ['required', 'array:id,name,price_toman,is_available,sale_type,sale_amount'],
            'variants.*.sale_type' => ['nullable', 'required_with:variants.*.sale_amount', Rule::enum(MenuSaleType::class)],
            'variants.*.sale_amount' => ['nullable', 'required_with:variants.*.sale_type', 'integer', 'between:0,2147483647'],
            'extras.*' => ['required', 'array:id,name,price_toman,is_available'],
        ];

        foreach (['variants', 'extras'] as $group) {
            $rules[$group] = ['present', 'array', 'list', 'max:50'];
            $rules[$group.'.*.id'] = ['sometimes', 'required', 'integer', 'min:1', 'distinct'];
            $rules[$group.'.*.name'] = ['required', 'string', 'max:255'];
            $rules[$group.'.*.price_toman'] = ['required', 'integer', 'between:0,2147483647'];
            $rules[$group.'.*.is_available'] = ['required', 'boolean'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sale_type.*' => __('menu.sale_invalid'),
            'sale_amount.*' => __('menu.sale_invalid'),
            'variants.*.sale_type.*' => __('menu.sale_invalid'),
            'variants.*.sale_amount.*' => __('menu.sale_invalid'),
            'variants.*.price_toman.*' => __('menu.product_price_invalid'),
            'extras.*.price_toman.*' => __('menu.product_price_invalid'),
            'variants.*' => __('menu.pricing_options_invalid'),
            'extras.*' => __('menu.pricing_options_invalid'),
        ];
    }
}
