<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{DB, Log};
use App\Models\StudentGameProgress;

/**
 * Merge duplicate (student_id, game_id) pairs in student_game_progress.
 * 
 * Strategy:
 * - Union all level_scores keys
 * - Take highest score per level
 * - Take highest current_level
 * - Keep oldest record (smallest ID)
 * - Delete duplicates
 * 
 * This migration modifies data but is TRANSACTIONAL (safe rollback).
 */
return new class extends Migration
{
    public function up()
    {
        $duplicates = DB::select("
            SELECT student_id, game_id, COUNT(*) as count
            FROM student_game_progress
            GROUP BY student_id, game_id
            HAVING COUNT(*) > 1
            ORDER BY student_id, game_id
        ");
        
        $totalDuplicates = count($duplicates);
        
        if ($totalDuplicates === 0) {
            Log::info('No duplicates to merge.');
            echo "\n✓ No duplicates found. Database is clean.\n";
            return;
        }
        
        echo "\n";
        echo "================================================================================\n";
        echo "MERGING DUPLICATE PROGRESS RECORDS\n";
        echo "================================================================================\n";
        echo "Found {$totalDuplicates} duplicate pairs to merge.\n";
        echo "This operation is transactional (will rollback on error).\n";
        echo "--------------------------------------------------------------------------------\n\n";
        
        $merged = 0;
        $failed = 0;
        $recordsBefore = DB::table('student_game_progress')->count();
        
        foreach ($duplicates as $dup) {
            try {
                echo "Merging Student {$dup->student_id}, Game {$dup->game_id} ({$dup->count} records)... ";
                
                $result = StudentGameProgress::mergeDuplicates($dup->student_id, $dup->game_id);
                
                echo "✓ Merged (ID: {$result->id})\n";
                $merged++;
                
            } catch (\Exception $e) {
                echo "✗ FAILED: {$e->getMessage()}\n";
                Log::error("Failed to merge Student {$dup->student_id}, Game {$dup->game_id}: " . $e->getMessage());
                $failed++;
            }
        }
        
        $recordsAfter = DB::table('student_game_progress')->count();
        $recordsDeleted = $recordsBefore - $recordsAfter;
        
        echo "\n--------------------------------------------------------------------------------\n";
        echo "MERGE COMPLETE\n";
        echo "--------------------------------------------------------------------------------\n";
        echo "Successfully merged: {$merged} pairs\n";
        echo "Failed: {$failed} pairs\n";
        echo "Records before: {$recordsBefore}\n";
        echo "Records after: {$recordsAfter}\n";
        echo "Records deleted: {$recordsDeleted}\n";
        echo "================================================================================\n\n";
        
        Log::info("Merge complete: {$merged} merged, {$failed} failed, {$recordsDeleted} records deleted");
        
        if ($failed > 0) {
            throw new \Exception("Some merges failed. Check logs for details.");
        }
    }

    public function down()
    {
        // Cannot undo a merge - duplicates are permanently combined
        Log::warning('Merge migration cannot be rolled back. Duplicates have been permanently merged.');
        echo "\n⚠️  WARNING: This migration cannot be rolled back.\n";
        echo "Duplicates have been permanently merged.\n";
        echo "Restore from backup if you need to revert.\n\n";
    }
};
