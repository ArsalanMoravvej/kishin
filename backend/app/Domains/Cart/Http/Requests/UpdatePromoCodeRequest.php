<?php

namespace App\Domains\Cart\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

final class UpdatePromoCodeRequest extends ParentPromoCodeRequest
{
    protected function uniqueCode(): Unique
    {
        return Rule::unique('promo_codes', 'code')->ignore((int) $this->route('promoCode'));
    }
}
