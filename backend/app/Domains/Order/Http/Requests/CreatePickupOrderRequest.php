<?php

namespace App\Domains\Order\Http\Requests;

use App\Domains\Checkout\Http\Requests\ParentPickupCheckoutRequest;

final class CreatePickupOrderRequest extends ParentPickupCheckoutRequest
{
    protected function prepareForValidation(): void
    {
        $key = $this->header('Idempotency-Key');
        $this->merge(['idempotency_key' => is_string($key) ? strtolower($key) : $key]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'items' => ['required', 'array', 'list', 'max:50'],
            'accepted_total_toman' => ['required', 'integer:strict', 'between:0,9007199254740991'],
            'idempotency_key' => ['required', 'uuid:4'],
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + [
            'accepted_total_toman.*' => __('checkout.invalid_total'),
            'idempotency_key.*' => __('order.invalid_request_key'),
        ];
    }
}
