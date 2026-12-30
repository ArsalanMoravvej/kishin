<?php

namespace App\Domains\Auth\Http\Requests;

use App\Domains\Ship\Http\Requests\ParentRequest;

final class StaffLoginRequest extends ParentRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['password' => ['required', 'string', 'max:72']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['password.*' => __('staff.password_required')];
    }
}
