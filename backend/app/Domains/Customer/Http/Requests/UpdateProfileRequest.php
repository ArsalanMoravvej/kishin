<?php

namespace App\Domains\Customer\Http\Requests;

use App\Domains\Ship\Http\Requests\ParentRequest;

final class UpdateProfileRequest extends ParentRequest
{
    public function authorize(): bool
    {
        abort_if($this->user() === null, 401, __('auth.unauthenticated'));

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'first_name' => ['bail', 'required', 'string', 'max:100'],
            'last_name' => ['bail', 'required', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'first_name' => __('customer.first_name'),
            'last_name' => __('customer.last_name'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => __('customer.name_required'),
            'string' => __('customer.name_invalid'),
            'max' => __('customer.name_too_long'),
        ];
    }
}
