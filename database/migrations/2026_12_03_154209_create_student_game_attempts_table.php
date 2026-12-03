<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * This table tracks EVERY game attempt (wins, losses, game-overs).
     * Enables progress tracking, improvement metrics, and accuracy calculation.
     */
    public function up(): void
    {
        Schema::create('student_game_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('game_id')->constrained()->onDelete('cascade');
            $table->integer('level');
            $table->integer('score')->default(0);
            $table->boolean('passed')->default(false); // true = level completed, false = failed/game-over
            
            // Question-level metrics (nullable for games that don't track this yet)
            $table->integer('correct_count')->nullable();
            $table->integer('total_questions')->nullable();
            
            // Timing data (nullable)
            $table->integer('time_seconds')->nullable();
            
            // Additional metadata (for future use: topics, difficulty, etc.)
            $table->json('questions_data')->nullable();
            
            $table->timestamp('played_at')->useCurrent();
            $table->timestamps();
            
            // Indexes for efficient queries
            $table->index(['student_id', 'game_id', 'played_at']);
            $table->index(['student_id', 'played_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_game_attempts');
    }
};
