<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema, DB, Log};

/**
 * Add unique constraint on (student_id, game_id) to prevent future duplicates.
 * 
 * IMPORTANT: Run AFTER merge_duplicate_progress_records migration.
 * This will fail if any duplicates still exist.
 */
return new class extends Migration
{
    public function up()
    {
        // Safety check: Verify no duplicates exist
        $duplicates = DB::select("
            SELECT student_id, game_id, COUNT(*) as count
            FROM student_game_progress
            GROUP BY student_id, game_id
            HAVING COUNT(*) > 1
        ");
        
        if (count($duplicates) > 0) {
            $message = "Cannot add unique constraint: " . count($duplicates) . " duplicate pairs still exist.\n";
            $message .= "Run the merge migration first: php artisan migrate:rollback && php artisan migrate";
            
            Log::error($message);
            echo "\n❌ ERROR: {$message}\n\n";
            
            throw new \Exception($message);
        }
        
        echo "\n✓ No duplicates found. Safe to add unique constraint.\n";
        
        Schema::table('student_game_progress', function (Blueprint $table) {
            $table->unique(['student_id', 'game_id'], 'unique_student_game');
        });
        
        echo "✓ Unique constraint added: (student_id, game_id)\n";
        echo "  Future duplicate inserts will be prevented.\n\n";
        
        Log::info('Added unique constraint on student_game_progress (student_id, game_id)');
    }

    public function down()
    {
        Schema::table('student_game_progress', function (Blueprint $table) {
            $table->dropUnique('unique_student_game');
        });
        
        echo "\n✓ Unique constraint removed.\n";
        echo "  Duplicates can be created again (not recommended).\n\n";
        
        Log::info('Dropped unique constraint on student_game_progress');
    }
};
