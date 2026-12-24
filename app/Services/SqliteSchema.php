<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SqliteSchema
{
    public static function hasColumn(string $table, string $column): bool
    {
        if (! self::isSafeIdentifier($table) || ! self::isSafeIdentifier($column)) {
            return false;
        }

        foreach (DB::select('PRAGMA table_info('.$table.')') as $info) {
            $name = is_array($info) ? ($info['name'] ?? null) : ($info->name ?? null);

            if ($name === $column) {
                return true;
            }
        }

        return false;
    }

    private static function isSafeIdentifier(string $value): bool
    {
        return (bool) preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value);
    }
}
