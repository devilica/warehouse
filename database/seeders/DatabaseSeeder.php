<?php

namespace Database\Seeders;

use App\Services\DashboardService;
use App\Services\DemoDateRoller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('demo.sql');

        if (! is_file($path)) {
            throw new RuntimeException('Demo data file database/demo.sql is missing.');
        }

        DB::statement('PRAGMA foreign_keys = OFF');

        foreach ($this->statements(file_get_contents($path)) as $statement) {
            if (str_starts_with($statement, 'PRAGMA ')) {
                continue;
            }

            DB::unprepared($statement);
        }

        DB::statement('PRAGMA foreign_keys = ON');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        app(DemoDateRoller::class)->rollIfNeeded();
        app(DashboardService::class)->clearCache();
    }

    /**
     * @return list<string>
     */
    private function statements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $inString = false;
        $length = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];

            if (! $inString && $char === '-' && ($sql[$i + 1] ?? '') === '-') {
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }

                continue;
            }

            if ($char === "'") {
                $buffer .= $char;

                if ($inString && ($sql[$i + 1] ?? '') === "'") {
                    $buffer .= "'";
                    $i++;

                    continue;
                }

                $inString = ! $inString;

                continue;
            }

            if (! $inString && $char === ';') {
                $statement = trim($buffer);

                if ($statement !== '') {
                    $statements[] = $statement;
                }

                $buffer = '';

                continue;
            }

            $buffer .= $char;
        }

        $statement = trim($buffer);

        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
    }
}
