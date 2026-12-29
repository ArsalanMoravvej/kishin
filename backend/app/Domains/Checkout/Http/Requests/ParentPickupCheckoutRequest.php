<?php

namespace App\Domains\Checkout\Http\Requests;

use App\Domains\Cart\Http\Requests\ParentCartRequest;
use App\Models\User;

abstract class ParentPickupCheckoutRequest extends ParentCartRequest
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
}
