<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Ship\Actions\ParentAction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

final class MeAction extends ParentAction
{
    public function handle(): ?User
    {
        return Auth::user();
    }
}
