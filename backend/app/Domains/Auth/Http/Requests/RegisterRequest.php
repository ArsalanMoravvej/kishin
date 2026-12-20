<?php

namespace App\Domains\Auth\Http\Requests;

use App\Domains\Ship\Http\Requests\ParentRequest;

final class RegisterRequest extends ParentRequest
{
    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        if (is_string($phone)) {
            $this->merge(['phone' => strtr($phone, [
                '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
                '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            ])]);
        }
    }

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
