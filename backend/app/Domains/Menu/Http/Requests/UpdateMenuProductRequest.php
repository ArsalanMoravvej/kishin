<?php

namespace App\Domains\Menu\Http\Requests;

final class UpdateMenuProductRequest extends ParentMenuProductRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'category_slug' => ['required', 'string', 'max:255'],
            'image_url' => ['present', 'nullable', 'url:http,https', 'max:255'],
            'is_published' => ['required', 'boolean'],
            'is_available' => ['required', 'boolean'],
        ]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return parent::messages() + [
            'category_slug.required' => __('menu.category_missing'),
            'category_slug.string' => __('menu.category_missing'),
            'category_slug.max' => __('menu.category_missing'),
            'image_url.present' => __('menu.product_image_invalid'),
            'is_published.required' => __('menu.product_publication_invalid'),
            'is_available.required' => __('menu.product_availability_invalid'),
        ];
    }
}
