<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $driver = DB::getDriverName();
        
        // Skip for SQLite (used in tests) - SQLite doesn't need explicit type conversion
        if ($driver === 'sqlite') {
            return;
        }
        
        // Check if display_badge column exists before attempting to convert
        $hasColumn = Schema::hasColumn('users', 'display_badge');
        
        if (!$hasColumn) {
            // Column doesn't exist yet, skip this migration
            // It will be added as JSON in a later migration
            return;
        }
        
        // PostgreSQL requires explicit USING clause for type conversion
        if ($driver === 'pgsql') {
            DB::statement("
                ALTER TABLE users 
                ALTER COLUMN display_badge TYPE json 
                USING CASE 
                    WHEN display_badge IS NULL OR display_badge = '' THEN NULL
                    ELSE json_build_array(display_badge)
                END
            ");
        }
    }

    public function down()
    {
        $driver = DB::getDriverName();
        
        // Skip for SQLite
        if ($driver === 'sqlite') {
            return;
        }
        
        // Convert back to varchar, taking first element of JSON array
        if ($driver === 'pgsql') {
            DB::statement("
                ALTER TABLE users 
                ALTER COLUMN display_badge TYPE varchar(100) 
                USING CASE 
                    WHEN display_badge IS NULL THEN NULL
                    WHEN jsonb_array_length(display_badge::jsonb) > 0 THEN display_badge->>0
                    ELSE NULL
                END
            ");
        }
    }
};
