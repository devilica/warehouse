<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DemoSqliteBootstrap
{
    public const VERCEL_DATABASE = '/tmp/wms.sqlite';

    public const SOURCE_DATABASE = 'demo.sqlite';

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
            $this->copyPreparedDatabaseIfNeeded();
            $this->assertReady();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function runningOnVercel(): bool
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');

        return (bool) (
            getenv('WMS_VERCEL')
            || isset($_SERVER['WMS_VERCEL'])
            || getenv('VERCEL')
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

    private function copyPreparedDatabaseIfNeeded(): void
    {
        if (is_file(self::VERCEL_DATABASE) && filesize(self::VERCEL_DATABASE) > 0) {
            return;
        }

        $source = database_path(self::SOURCE_DATABASE);

        if (! is_file($source)) {
            throw new \RuntimeException('Prepared demo database database/demo.sqlite is missing.');
        }

        if (! copy($source, self::VERCEL_DATABASE)) {
            throw new \RuntimeException('Unable to copy the demo SQLite database to /tmp/wms.sqlite.');
        }

        DB::purge('sqlite');
        DB::reconnect('sqlite');
    }

    private function assertReady(): void
    {
        $ready = Schema::hasTable('users')
            && Schema::hasTable('purchase_orders')
            && DB::table('users')->exists()
            && DB::table('purchase_orders')->exists();

        if (! $ready) {
            throw new \RuntimeException('The copied demo SQLite database is missing users or purchase orders.');
        }
    }
}
