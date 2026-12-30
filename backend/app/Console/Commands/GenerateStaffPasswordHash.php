<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

final class GenerateStaffPasswordHash extends Command
{
    protected $signature = 'menu:password-hash {--write-local : Save the hash directly to the local .env file}';

    protected $description = 'Generate a password hash for the catalog staff login';

    public function handle(): int
    {
        $writeLocally = $this->option('write-local');
        $path = app()->environmentFilePath();
        if ($writeLocally && (! app()->isLocal() || ! File::isFile($path))) {
            $this->error('Writing the password hash requires an existing local .env file.');

            return self::FAILURE;
        }

        $password = $this->secret('Staff password (16 to 72 bytes)', false);
        if (! is_string($password) || strlen($password) < 16 || strlen($password) > 72) {
            $this->error('Enter a password between 16 and 72 bytes.');

            return self::INVALID;
        }

        if ($password !== $this->secret('Repeat the staff password', false)) {
            $this->error('The passwords did not match.');

            return self::INVALID;
        }

        $setting = "KISHIN_STAFF_PASSWORD_HASH='".password_hash($password, PASSWORD_BCRYPT)."'";

        if ($writeLocally) {
            $contents = preg_replace('/^KISHIN_STAFF_PASSWORD_HASH=.*(?:\R|\z)/m', '', File::get($path));
            File::replace($path, rtrim($contents ?? '')."\n".$setting."\n", 0600);
            $this->info('Staff password hash saved to the local .env file.');
        } else {
            $this->line($setting);
        }

        return self::SUCCESS;
    }
}
