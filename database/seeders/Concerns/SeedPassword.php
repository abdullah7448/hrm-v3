<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Str;

trait SeedPassword
{
    /**
     * "password123" is only for local/demo databases. In production every seeded account gets
     * a random password (or SEED_ADMIN_PASSWORD), printed once to the console.
     */
    protected static function seedPassword($seeder): string
    {
        if (! app()->isProduction()) {
            return 'password123';
        }

        static $password = null;
        if ($password === null) {
            $password = (string) (env('SEED_ADMIN_PASSWORD') ?: Str::password(16, symbols: false));
            $seeder->command?->warn("Seeded admin password (production): {$password} — store it safely and change it after first login.");
        }

        return $password;
    }
}
