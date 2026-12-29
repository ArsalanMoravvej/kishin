<?php

namespace App\Domains\Cart\Http\Requests;

use App\Domains\Ship\Http\Requests\ParentRequest;
use Closure;

abstract class ParentCartRequest extends ParentRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'promo_code' => ['nullable', 'string', 'max:40', 'regex:/\A[A-Za-z0-9][A-Za-z0-9_-]*\z/'],
            'items' => ['present', 'array', 'list', 'max:50'],
            'items.*' => ['required', 'array:slug,quantity,variant_id,extra_ids'],
            'items.*.slug' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer:strict', 'between:1,100'],
            'items.*.variant_id' => ['nullable', 'integer:strict', 'min:1'],
            'items.*.extra_ids' => ['bail', 'sometimes', 'array', 'list', 'max:50',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (count($value) !== count(array_unique($value, SORT_REGULAR))) {
                        $fail('cart.duplicate_extra')->translate();
                    }
                },
            ],
            'items.*.extra_ids.*' => ['required', 'integer:strict', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'promo_code.*' => __('cart.promo_invalid'),
            'items.*.quantity.*' => __('cart.invalid_quantity'),
            'items.*' => __('cart.invalid_items'),
        ];
    }
}
