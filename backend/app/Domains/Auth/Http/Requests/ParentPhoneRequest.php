<?php

namespace App\Domains\Auth\Http\Requests;

use App\Domains\Auth\Support\Digits;
use App\Domains\Ship\Http\Requests\ParentRequest;

abstract class ParentPhoneRequest extends ParentRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => Digits::normalize($this->input('phone'))]);
    }

    /** @return array<string,list<string>> */
    public function rules(): array
    {
        return ['phone' => ['bail', 'required', 'string', 'regex:/^09[0-9]{9}$/D']];
    }

    public function messages(): array
    {
        return [
            'phone.required' => __('auth.phone_required'),
            'phone.string' => __('auth.phone_invalid'),
            'phone.regex' => __('auth.phone_invalid'),
        ];
    }
}
