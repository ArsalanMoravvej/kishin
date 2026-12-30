<?php

namespace App\Domains\Auth\Services;

use Illuminate\Contracts\Session\Session;

final class StaffMenuSession
{
    private const string KEY = 'kishin.staff.menu';

    public function authenticated(Session $session): bool
    {
        $hash = config('kishin.staff_password_hash');
        $proof = $session->get(self::KEY);

        return is_string($hash) && $hash !== '' && is_string($proof)
            && hash_equals(hash('sha256', $hash), $proof);
    }

    public function start(Session $session, #[\SensitiveParameter] string $password): void
    {
        $hash = config('kishin.staff_password_hash');
        abort_unless(is_string($hash) && $hash !== '', 503, __('staff.unavailable'));
        abort_unless(strlen($password) <= 72 && password_verify($password, $hash), 422, __('staff.password_invalid'));

        $session->invalidate();
        $session->regenerateToken();
        $session->put(self::KEY, hash('sha256', $hash));
    }

    public function end(Session $session): void
    {
        $session->invalidate();
        $session->regenerateToken();
    }
}
