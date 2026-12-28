<?php

namespace App\Domains\Customer\Http\Requests;

use App\Domains\Auth\Support\Digits;
use App\Domains\Ship\Http\Requests\ParentRequest;

abstract class ParentAddressRequest extends ParentRequest
{
    public function authorize(): bool
    {
        abort_if($this->user() === null, 401, __('auth.unauthenticated'));

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['recipient_phone' => Digits::normalize($this->input('recipient_phone'))]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'title' => ['bail', 'required', 'string', 'max:100'],
            'address' => ['bail', 'required', 'string', 'max:1000'],
            'latitude' => ['bail', 'required', 'numeric', 'between:-90,90'],
            'longitude' => ['bail', 'required', 'numeric', 'between:-180,180'],
            'plaque' => ['bail', 'nullable', 'string', 'max:50'],
            'unit' => ['bail', 'nullable', 'string', 'max:50'],
            'recipient_name' => ['bail', 'nullable', 'required_with:recipient_phone', 'string', 'max:200'],
            'recipient_phone' => ['bail', 'nullable', 'required_with:recipient_name', 'string', 'regex:/^09[0-9]{9}$/D'],
            'delivery_notes' => ['bail', 'nullable', 'string', 'max:1000'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => __('customer.address_fields.title'),
            'address' => __('customer.address_fields.address'),
            'plaque' => __('customer.address_fields.plaque'),
            'unit' => __('customer.address_fields.unit'),
            'recipient_name' => __('customer.address_fields.recipient_name'),
            'recipient_phone' => __('customer.address_fields.recipient_phone'),
            'delivery_notes' => __('customer.address_fields.delivery_notes'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => __('customer.address_required'),
            'latitude.required' => __('customer.invalid_location'),
            'longitude.required' => __('customer.invalid_location'),
            'required_with' => __('customer.recipient_required'),
            'string' => __('customer.address_text'),
            'max' => __('customer.address_length'),
            'numeric' => __('customer.invalid_location'),
            'between' => __('customer.invalid_location'),
            'regex' => __('customer.invalid_recipient_phone'),
            'boolean' => __('customer.invalid_default'),
        ];
    }
}
