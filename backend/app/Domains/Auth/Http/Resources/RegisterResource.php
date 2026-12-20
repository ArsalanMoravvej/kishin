<?php

namespace App\Domains\Auth\Http\Resources;

use App\Domains\Auth\Actions\RegisterAction;
use App\Domains\Ship\Http\Resources\ParentResource;
use Illuminate\Http\Request;

final class RegisterResource extends ParentResource
{
    public function toArray(Request $request): array
    {
        return [
            'phone' => $this->resource->phone,
            'expires_in' => RegisterAction::EXPIRES_IN,
            'resend_after' => RegisterAction::RESEND_AFTER,
        ];
    }

    public function with(Request $request): array
    {
        return ['message' => __('auth.code_sent')];
    }
}
