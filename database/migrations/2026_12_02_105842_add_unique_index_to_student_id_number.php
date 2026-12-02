<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, find and fix duplicate student_id_numbers
        $duplicates = DB::select("
            SELECT student_id_number, COUNT(*) as count 
            FROM users 
            WHERE student_id_number IS NOT NULL 
            GROUP BY student_id_number 
            HAVING COUNT(*) > 1
        ");

        // For each duplicate, append a suffix to make them unique
        foreach ($duplicates as $duplicate) {
            $users = DB::table('users')
                ->where('student_id_number', $duplicate->student_id_number)
                ->orderBy('id')
                ->get();

            $counter = 1;
            foreach ($users as $user) {
                if ($counter > 1) {
                    // Append counter to make it unique (e.g., 2024-0031-2, 2024-0031-3)
                    $newIdNumber = $duplicate->student_id_number . '-' . $counter;
                    
                    DB::table('users')
                        ->where('id', $user->id)
                        ->update([
                            'student_id_number' => $newIdNumber,
                            'password' => bcrypt($newIdNumber), // Update password too
                        ]);
                }
                $counter++;
            }
        }

        // Now add the unique constraint
        Schema::table('users', function (Blueprint $table) {
            $table->unique('student_id_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['student_id_number']);
        });
    }
};
