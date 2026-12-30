<?php

namespace App\Domains\Auth\Actions;

use App\Domains\Auth\Services\StaffMenuSession;
use App\Domains\Ship\Actions\ParentAction;
use Illuminate\Contracts\Session\Session;

final class LogoutStaffAction extends ParentAction
{
    public function __construct(private readonly StaffMenuSession $staffSession) {}

    public function handle(Session $session): void
    {
        $this->staffSession->end($session);
    }
}
