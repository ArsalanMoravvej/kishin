<?php

namespace App\Domains\Location\Http\Requests;

use App\Domains\Ship\Http\Requests\ParentRequest;

final class GeocodeRequest extends ParentRequest
{
    public function authorize(): bool
    {
        abort_if($this->user() === null, 401, __('auth.unauthenticated'));

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['address' => ['bail', 'required', 'string', 'max:1000']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['address' => __('customer.address_fields.address')];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => __('customer.address_required'),
            'string' => __('customer.address_text'),
            'max' => __('customer.address_length'),
        ];
    }
}
