<?php

namespace App\Domains\Menu\Http\Requests;

use App\Domains\Ship\Http\Requests\ParentRequest;

final class CreateMenuCategoryRequest extends ParentRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.*' => __('staff.category_name_invalid')];
    }
}
