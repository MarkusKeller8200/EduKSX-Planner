<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Eigenes Schema je Modul in PostgreSQL (PL7, vorläufig): «planner» heute, «staffing» später daneben. */
final class DatabaseSchema
{
    public static function ensure(): void
    {
        $schema = (string) config('database.connections.pgsql.search_path', 'planner');
        if (preg_match('/^[a-z][a-z0-9_]*$/', $schema) === 1 && DB::scalar('select 1 from pg_namespace where nspname = ?', [$schema]) === null) {
            DB::statement("create schema \"{$schema}\"");
        }
    }
}
