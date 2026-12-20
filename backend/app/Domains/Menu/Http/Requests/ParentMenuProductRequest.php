<?php

namespace App\Domains\Menu\Http\Requests;

use App\Domains\Auth\Support\Digits;
use App\Domains\Ship\Http\Requests\ParentRequest;
use Illuminate\Support\Facades\Gate;

abstract class ParentMenuProductRequest extends ParentRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['price_toman' => Digits::normalize($this->input('price_toman'))]);
    }

    public function authorize(): bool
    {
        abort_if($this->user() === null, 401, __('auth.unauthenticated'));

        Gate::authorize('manage-menu');

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'price_toman' => ['required', 'integer', 'between:0,2147483647'],
            'image_url' => ['nullable', 'url:http,https', 'max:255'],
            'is_published' => ['sometimes', 'boolean'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => __('menu.product_name_invalid'),
            'name.string' => __('menu.product_name_invalid'),
            'name.max' => __('menu.product_name_invalid'),
            'description.required' => __('menu.product_description_invalid'),
            'description.string' => __('menu.product_description_invalid'),
            'description.max' => __('menu.product_description_invalid'),
            'price_toman.required' => __('menu.product_price_invalid'),
            'price_toman.integer' => __('menu.product_price_invalid'),
            'price_toman.between' => __('menu.product_price_invalid'),
            'image_url.url' => __('menu.product_image_invalid'),
            'image_url.max' => __('menu.product_image_invalid'),
            'is_published.boolean' => __('menu.product_publication_invalid'),
            'is_available.boolean' => __('menu.product_availability_invalid'),
        ];
    }
}
