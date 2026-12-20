<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Ship\Actions\ParentAction;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;

final class LogoutAction extends ParentAction
{
    public function handle(Session $session): void
    {
        Auth::logoutCurrentDevice();

        $session->invalidate();
        $session->regenerateToken();
    }
}
