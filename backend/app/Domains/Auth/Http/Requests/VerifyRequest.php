<?php

namespace App\Domains\Auth\Http\Requests;

use App\Domains\Auth\Support\Digits;

final class VerifyRequest extends ParentPhoneRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge(['code' => Digits::normalize($this->input('code'))]);
    }

    /** @return array<string,list<string>> */
    public function rules(): array
    {
        return parent::rules() + [
            'code' => ['bail', 'required', 'string', 'regex:/^[0-9]{6}$/D'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'code.required' => __('auth.code_required'),
            'code.string' => __('auth.code_format'),
            'code.regex' => __('auth.code_format'),
        ];
    }
}
