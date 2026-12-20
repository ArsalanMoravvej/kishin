<?php

namespace App\Domains\Auth\Http\Requests;

use App\Domains\Auth\Support\Digits;

final class LoginRequest extends ParentPhoneRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->has('code')) {
            $this->merge(['code' => Digits::normalize($this->input('code'))]);
        }
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return parent::rules() + [
            'code' => ['sometimes', 'bail', 'required', 'string', 'regex:/^[0-9]{6}$/D'],
            'password' => ['missing'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + [
            'code.required' => __('auth.code_required'),
            'code.string' => __('auth.code_format'),
            'code.regex' => __('auth.code_format'),
            'password.missing' => __('auth.otp_only'),
        ];
    }
}
