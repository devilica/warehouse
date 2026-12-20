<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoSqliteBootstrap
{
    public const VERCEL_DATABASE = '/tmp/wms.sqlite';

    public function ensure(): void
    {
        if (! $this->runningOnVercel()) {
            return;
        }

        $this->forceSqliteConfig();

        $lockPath = self::VERCEL_DATABASE.'.lock';
        $lock = fopen($lockPath, 'c');

        if ($lock === false) {
            throw new \RuntimeException('Unable to lock the demo SQLite database.');
        }

        try {
            flock($lock, LOCK_EX);
            $this->migrateAndSeedIfNeeded();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function runningOnVercel(): bool
    {
        return (bool) (env('VERCEL') || env('VERCEL_ENV') || env('VERCEL_URL') || getenv('VERCEL'));
    }

    private function forceSqliteConfig(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => self::VERCEL_DATABASE,
            'database.connections.sqlite.url' => null,
        ]);

        DB::purge('sqlite');
        DB::reconnect('sqlite');
    }

    private function migrateAndSeedIfNeeded(): void
    {
        if (! is_file(self::VERCEL_DATABASE)) {
            touch(self::VERCEL_DATABASE);
        }

        if (Schema::hasTable('users') && DB::table('users')->exists()) {
            return;
        }

        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);
    }
}
