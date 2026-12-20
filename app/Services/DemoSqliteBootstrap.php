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

        $this->forceRuntimeConfig();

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
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');

        return (bool) (
            getenv('VERCEL')
            || getenv('VERCEL_ENV')
            || getenv('VERCEL_URL')
            || isset($_SERVER['VERCEL'])
            || is_dir('/var/task')
            || str_contains($host, 'vercel.app')
        );
    }

    public function forceRuntimeConfig(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => self::VERCEL_DATABASE,
            'database.connections.sqlite.url' => null,
            'cache.default' => 'array',
            'session.driver' => 'cookie',
            'logging.default' => 'stderr',
            'view.compiled' => '/tmp/views',
        ]);

        if (! is_dir('/tmp/views')) {
            mkdir('/tmp/views', 0777, true);
        }

        DB::purge('sqlite');
        DB::reconnect('sqlite');
    }

    private function migrateAndSeedIfNeeded(): void
    {
        if (! is_file(self::VERCEL_DATABASE)) {
            touch(self::VERCEL_DATABASE);
        }

        $ready = Schema::hasTable('users')
            && Schema::hasTable('purchase_orders')
            && DB::table('users')->exists()
            && DB::table('purchase_orders')->exists();

        if ($ready) {
            return;
        }

        $migrate = Artisan::call('migrate', ['--force' => true]);
        if ($migrate !== 0) {
            throw new \RuntimeException('Demo SQLite migrate failed: '.Artisan::output());
        }

        $seed = Artisan::call('db:seed', ['--force' => true]);
        if ($seed !== 0) {
            throw new \RuntimeException('Demo SQLite seed failed: '.Artisan::output());
        }
    }
}
