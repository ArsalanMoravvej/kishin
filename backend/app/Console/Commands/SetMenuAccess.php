<?php

namespace App\Console\Commands;

use App\Domains\Auth\Support\Digits;
use App\Models\User;
use Illuminate\Console\Command;

final class SetMenuAccess extends Command
{
    protected $signature = 'menu:access {phone : Existing account phone number} {access : grant or revoke}';

    protected $description = 'Grant or revoke access to manage the menu';

    public function handle(): int
    {
        $phone = Digits::normalize($this->argument('phone'));
        $access = $this->argument('access');

        if (! is_string($phone) || ! preg_match('/^09[0-9]{9}$/D', $phone) || ! in_array($access, ['grant', 'revoke'], true)) {
            $this->error(__('menu.invalid_access_arguments'));

            return self::INVALID;
        }

        $user = User::query()->where('phone', $phone)->first();

        if ($user === null || ($access === 'grant' && $user->phone_verified_at === null)) {
            $this->error(__('menu.verified_account_required'));

            return self::FAILURE;
        }

        $user->can_manage_menu = $access === 'grant';
        $user->save();

        $this->info(__('menu.access_updated'));

        return self::SUCCESS;
    }
}
