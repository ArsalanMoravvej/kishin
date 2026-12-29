<?php

namespace App\Domains\Checkout\Http\Requests;

final class ReviewPickupCheckoutRequest extends ParentPickupCheckoutRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return parent::rules() + [
            'accepted_total_toman' => ['nullable', 'integer:strict', 'between:0,9007199254740991'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + [
            'accepted_total_toman.*' => __('checkout.invalid_total'),
        ];
    }
}
