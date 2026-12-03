<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add foreign key constraints for data integrity.
 * 
 * Benefits:
 * - Prevents orphaned records
 * - Automatic cleanup on deletion (CASCADE)
 * - Database-level referential integrity
 * - Improves query performance (creates indexes automatically)
 * 
 * Note: This migration uses CASCADE delete for most relationships,
 * meaning when a parent record is deleted, all related child records
 * are automatically deleted as well.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Student Game Progress
        // When student or game is deleted, delete all progress records
        Schema::table('student_game_progress', function (Blueprint $table) {
            $table->foreign('student_id', 'fk_sgp_student')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
                
            $table->foreign('game_id', 'fk_sgp_game')
                ->references('id')
                ->on('games')
                ->onDelete('cascade');
        });
        
        // 2. Student Game Attempts (Most important - largest table)
        // When student or game is deleted, delete all attempt records
        Schema::table('student_game_attempts', function (Blueprint $table) {
            $table->foreign('student_id', 'fk_sga_student')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
                
            $table->foreign('game_id', 'fk_sga_game')
                ->references('id')
                ->on('games')
                ->onDelete('cascade');
        });
        
        // 3. Classroom Student (Junction Table)
        // When classroom or student is deleted, remove enrollment
        Schema::table('classroom_student', function (Blueprint $table) {
            $table->foreign('classroom_id', 'fk_cs_classroom')
                ->references('id')
                ->on('classrooms')
                ->onDelete('cascade');
                
            $table->foreign('student_id', 'fk_cs_student')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
        
        // 4. Student Analytics
        // When student is deleted, delete their analytics
        Schema::table('student_analytics', function (Blueprint $table) {
            $table->foreign('student_id', 'fk_sa_student')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
        
        // 5. Student Badges
        // When student is deleted, delete their badges
        Schema::table('student_badges', function (Blueprint $table) {
            $table->foreign('student_id', 'fk_sb_student')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
        
        // 6. Student Daily Activity
        // When student is deleted, delete their activity records
        Schema::table('student_daily_activity', function (Blueprint $table) {
            $table->foreign('student_id', 'fk_sda_student')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
        
        // 7. Classrooms -> Teacher
        // When teacher is deleted, delete their classrooms
        Schema::table('classrooms', function (Blueprint $table) {
            $table->foreign('teacher_id', 'fk_classrooms_teacher')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
        
        // 8. Notifications -> User
        // When user is deleted, delete their notifications
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_notifications_user')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
        
        // 9. Teacher Notifications
        // When teacher is deleted, delete their notifications
        Schema::table('teacher_notifications', function (Blueprint $table) {
            $table->foreign('teacher_id', 'fk_tn_teacher')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
        
        // 10. Profile Change Logs
        // When user is deleted, delete their change logs
        Schema::table('profile_change_logs', function (Blueprint $table) {
            $table->foreign('user_id', 'fk_pcl_user')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
        
        // 11. Users -> Created By Teacher (Optional relationship)
        // When teacher is deleted, set created_by_teacher_id to NULL (keep students)
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('created_by_teacher_id', 'fk_users_created_by_teacher')
                ->references('id')
                ->on('users')
                ->onDelete('set null');  // Don't delete students if teacher leaves
        });
        
        // 12. Quiz Questions -> Quiz
        // When quiz is deleted, delete all questions
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->foreign('quiz_id', 'fk_qq_quiz')
                ->references('id')
                ->on('quizzes')
                ->onDelete('cascade');
        });
        
        // 13. Quizzes -> Teacher
        // When teacher is deleted, delete their quizzes
        Schema::table('quizzes', function (Blueprint $table) {
            $table->foreign('teacher_id', 'fk_quizzes_teacher')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
        
        echo "\n✅ Foreign key constraints added successfully!\n";
        echo "   Benefits:\n";
        echo "   - Automatic cleanup of related records\n";
        echo "   - Prevents orphaned data\n";
        echo "   - Database-level integrity enforcement\n";
        echo "   - Additional indexes created automatically\n\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop foreign keys in reverse order
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropForeign('fk_quizzes_teacher');
        });
        
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropForeign('fk_qq_quiz');
        });
        
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign('fk_users_created_by_teacher');
        });
        
        Schema::table('profile_change_logs', function (Blueprint $table) {
            $table->dropForeign('fk_pcl_user');
        });
        
        Schema::table('teacher_notifications', function (Blueprint $table) {
            $table->dropForeign('fk_tn_teacher');
        });
        
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign('fk_notifications_user');
        });
        
        Schema::table('classrooms', function (Blueprint $table) {
            $table->dropForeign('fk_classrooms_teacher');
        });
        
        Schema::table('student_daily_activity', function (Blueprint $table) {
            $table->dropForeign('fk_sda_student');
        });
        
        Schema::table('student_badges', function (Blueprint $table) {
            $table->dropForeign('fk_sb_student');
        });
        
        Schema::table('student_analytics', function (Blueprint $table) {
            $table->dropForeign('fk_sa_student');
        });
        
        Schema::table('classroom_student', function (Blueprint $table) {
            $table->dropForeign('fk_cs_student');
            $table->dropForeign('fk_cs_classroom');
        });
        
        Schema::table('student_game_attempts', function (Blueprint $table) {
            $table->dropForeign('fk_sga_game');
            $table->dropForeign('fk_sga_student');
        });
        
        Schema::table('student_game_progress', function (Blueprint $table) {
            $table->dropForeign('fk_sgp_game');
            $table->dropForeign('fk_sgp_student');
        });
        
        echo "\n✅ Foreign key constraints removed.\n\n";
    }
};
