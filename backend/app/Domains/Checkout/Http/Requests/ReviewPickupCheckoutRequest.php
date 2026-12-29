<?php

namespace App\Domains\Checkout\Http\Requests;

use App\Domains\Cart\Http\Requests\ParentCartRequest;
use App\Models\User;

final class ReviewPickupCheckoutRequest extends ParentCartRequest
{
    public function authorize(): bool
    {
        $this->verifiedCustomer();

        return true;
    }

    public function verifiedCustomer(): User
    {
        $user = $this->user();
        abort_unless($user instanceof User, 401, __('auth.unauthenticated'));
        abort_if($user->phone_verified_at === null || blank($user->phone), 403, __('checkout.verify_phone'));

        return $user;
    }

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
