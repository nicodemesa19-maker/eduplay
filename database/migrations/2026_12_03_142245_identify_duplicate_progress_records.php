<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\{DB, Log};

/**
 * DRY RUN: Identify duplicate (student_id, game_id) pairs.
 * 
 * This migration does NOT modify any data.
 * It only logs the duplicates found for review.
 * 
 * Run this first, review the output, then proceed with merge migration.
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
            ORDER BY count DESC, student_id, game_id
        ");
        
        $totalDuplicates = count($duplicates);
        $totalRecords = collect($duplicates)->sum('count');
        $extraRecords = $totalRecords - $totalDuplicates;
        
        $message = "\n";
        $message .= "================================================================================\n";
        $message .= "DUPLICATE PROGRESS RECORDS SCAN (DRY RUN)\n";
        $message .= "================================================================================\n\n";
        
        if ($totalDuplicates === 0) {
            $message .= "✓ No duplicates found. Database is clean.\n\n";
            Log::info($message);
            echo $message;
            return;
        }
        
        $message .= "Found {$totalDuplicates} duplicate (student, game) pairs\n";
        $message .= "Total records involved: {$totalRecords}\n";
        $message .= "Extra records to merge: {$extraRecords}\n\n";
        $message .= "Details:\n";
        $message .= str_repeat("-", 80) . "\n";
        $message .= sprintf("%-12s %-10s %-10s %-40s\n", "Student ID", "Game ID", "Count", "Note");
        $message .= str_repeat("-", 80) . "\n";
        
        foreach ($duplicates as $dup) {
            $note = $dup->count > 2 ? "⚠ HIGH: {$dup->count} records" : "";
            $message .= sprintf("%-12d %-10d %-10d %-40s\n", 
                $dup->student_id, 
                $dup->game_id, 
                $dup->count,
                $note
            );
        }
        
        $message .= str_repeat("-", 80) . "\n\n";
        $message .= "Next steps:\n";
        $message .= "1. Review this output\n";
        $message .= "2. Run the merge migration: php artisan migrate (next migration)\n";
        $message .= "3. Verify results\n";
        $message .= "4. Add unique constraint migration\n\n";
        $message .= "================================================================================\n";
        
        Log::info($message);
        echo $message;
    }

    public function down()
    {
        // This is a read-only migration, nothing to rollback
    }
};
