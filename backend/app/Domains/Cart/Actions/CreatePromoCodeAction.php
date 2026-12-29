<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Cart\Data\PromoCodeData;
use App\Domains\Cart\Services\SavePromoCode;
use App\Domains\Ship\Actions\ParentAction;
use App\Models\PromoCode;

final class CreatePromoCodeAction extends ParentAction
{
    public function __construct(private readonly SavePromoCode $save) {}

    public function handle(PromoCodeData $data): PromoCode
    {
        return $this->save->handle($data);
    }
}
