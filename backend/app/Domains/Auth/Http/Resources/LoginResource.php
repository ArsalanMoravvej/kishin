<?php

namespace App\Domains\Auth\Http\Resources;

use App\Domains\Auth\Services\PhoneCodes;
use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

final class LoginResource extends ParentResource
{
    public function __construct(string $phone, private readonly bool $authenticated)
    {
        parent::__construct($phone);
    }

    /** @return array<string, bool|int|string> */
    public function toArray(Request $request): array
    {
        return [
            'phone' => $this->resource,
            'authenticated' => $this->authenticated,
            ...($this->authenticated ? [] : [
                'expires_in' => PhoneCodes::EXPIRES_IN,
                'resend_after' => PhoneCodes::RESEND_AFTER,
            ]),
        ];
    }

    /** @return array{message: string} */
    public function with(Request $request): array
    {
        return ['message' => __($this->authenticated ? 'auth.signed_in' : 'auth.login_requested')];
    }
}
