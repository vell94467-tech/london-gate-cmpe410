<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();
        if (! in_array($driver, ['mysql', 'sqlite'], true)) {
            throw new RuntimeException("The travel agency schema does not support database driver [$driver].");
        }

        $schema = file_get_contents(database_path("schema/travel-agency.$driver.sql"));
        preg_match_all('/CREATE TABLE\s+(\w+)\s*\(.*?\)(?: ENGINE=InnoDB)?;/s', $schema, $tables, PREG_SET_ORDER);
        foreach ($tables as $table) {
            // Existing business tables and their records are preserved.
            if (! Schema::hasTable($table[1])) {
                DB::unprepared($table[0]);
            }
        }
    }

    public function down(): void
    {
        // Business records predate Laravel; rollback must not drop those tables.
    }
};
