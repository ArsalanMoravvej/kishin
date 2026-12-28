<?php

namespace App\Domains\Location\Http\Requests;

use App\Domains\Ship\Http\Requests\ParentRequest;

final class ReverseGeocodeRequest extends ParentRequest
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
            'latitude' => ['bail', 'required', 'numeric', 'between:-90,90'],
            'longitude' => ['bail', 'required', 'numeric', 'between:-180,180'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => __('customer.invalid_location'),
            'numeric' => __('customer.invalid_location'),
            'between' => __('customer.invalid_location'),
        ];
    }
}
