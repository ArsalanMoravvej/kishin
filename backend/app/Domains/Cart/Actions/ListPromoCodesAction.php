<?php

namespace App\Domains\Cart\Actions;

use App\Domains\Ship\Actions\ParentAction;
use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Collection;

final class ListPromoCodesAction extends ParentAction
{
    /** @return Collection<int, PromoCode> */
    public function handle(): Collection
    {
        return PromoCode::query()->with(['categories:id', 'products:id', 'variants:id'])->latest('id')->get();
    }
}
