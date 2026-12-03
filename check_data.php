<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Checking for data in all schemas...\n\n";

try {
    // Check all schemas
    $schemas = DB::select("SELECT schema_name FROM information_schema.schemata WHERE schema_name NOT IN ('pg_catalog', 'information_schema')");
    
    foreach ($schemas as $schema) {
        echo "Schema: {$schema->schema_name}\n";
        
        // Check if users table exists in this schema
        $tables = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = ?", [$schema->schema_name]);
        
        foreach ($tables as $table) {
            if ($table->tablename === 'users') {
                // Count users in this schema
                $count = DB::select("SELECT COUNT(*) as count FROM {$schema->schema_name}.users")[0]->count;
                echo "  ✓ Found users table with {$count} records\n";
                
                if ($count > 0) {
                    // Show first few users
                    $users = DB::select("SELECT id, email, role FROM {$schema->schema_name}.users LIMIT 5");
                    foreach ($users as $user) {
                        echo "    - {$user->email} ({$user->role})\n";
                    }
                }
            }
        }
    }
    
    echo "\n--- Current 'public' schema check ---\n";
    echo "Users in public schema: " . DB::table('users')->count() . "\n";
    echo "Games in public schema: " . DB::table('games')->count() . "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
