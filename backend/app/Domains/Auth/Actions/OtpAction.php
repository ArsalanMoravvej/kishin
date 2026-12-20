<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Data\OtpData;
use App\Domains\Auth\Services\PhoneCodes;
use App\Domains\Ship\Actions\ParentAction;

final class OtpAction extends ParentAction
{
    public function __construct(private readonly PhoneCodes $codes) {}

    public function handle(OtpData $data): void
    {
        $this->codes->issue($data->phone);
    }
}
