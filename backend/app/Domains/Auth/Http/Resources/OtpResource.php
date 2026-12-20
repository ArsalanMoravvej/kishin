<?php

namespace App\Domains\Auth\Http\Resources;

use App\Domains\Auth\Services\PhoneCodes;
use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

final class OtpResource extends ParentResource
{
    /** @return array<string,int|string|bool|null> */
    public function toArray(Request $request): array
    {
        return [
            'phone' => $this->resource->phone,
            'expires_in' => PhoneCodes::EXPIRES_IN,
            'resend_after' => PhoneCodes::RESEND_AFTER,
        ];
    }

    /** @return array{message:string} */
    public function with(Request $request): array
    {
        return ['message' => __('auth.code_sent')];
    }
}
