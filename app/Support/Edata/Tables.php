<?php

namespace App\Support\Edata;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * "Does this table exist?" without asking the database on every page.
 * Each check is a slow information_schema query, and a page asked several of them.
 * A table that exists is remembered for a day; a missing one is checked again next time,
 * so a table added by a later migration is seen at once.
 */
class Tables
{
    private static array $known = [];

    public static function has(string $table): bool
    {
        if (isset(self::$known[$table])) {
            return true;
        }
        $key = 'edata.table.' . $table;
        try {
            if (Cache::get($key)) {
                return self::$known[$table] = true;
            }
        } catch (\Throwable $e) {
            // No cache available: ask the database below.
        }
        if (!Schema::hasTable($table)) {
            return false;
        }
        try {
            Cache::put($key, true, now()->addDay());
        } catch (\Throwable $e) {
            // Still correct, only slower next time.
        }

        return self::$known[$table] = true;
    }
}
