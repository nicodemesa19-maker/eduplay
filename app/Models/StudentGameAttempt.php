<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Records every game attempt (wins, losses, game-overs).
 * 
 * @property int $id
 * @property int $student_id
 * @property int $game_id
 * @property int $level
 * @property int $score
 * @property bool $passed
 * @property int|null $correct_count
 * @property int|null $total_questions
 * @property int|null $time_seconds
 * @property array|null $questions_data
 * @property \Illuminate\Support\Carbon $played_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class StudentGameAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'game_id',
        'level',
        'score',
        'passed',
        'correct_count',
        'total_questions',
        'time_seconds',
        'questions_data',
        'played_at',
    ];

    protected $casts = [
        'passed' => 'boolean',
        'questions_data' => 'array',
        'played_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function game()
    {
        return $this->belongsTo(Game::class);
    }

    /**
     * Calculate accuracy percentage for this attempt.
     * Returns null if question data not available.
     */
    public function getAccuracyAttribute(): ?float
    {
        if ($this->correct_count === null || $this->total_questions === null || $this->total_questions === 0) {
            return null;
        }

        return round(($this->correct_count / $this->total_questions) * 100, 1);
    }

    /**
     * Get average time per question in seconds.
     * Returns null if data not available.
     */
    public function getAvgTimePerQuestionAttribute(): ?float
    {
        if ($this->time_seconds === null || $this->total_questions === null || $this->total_questions === 0) {
            return null;
        }

        return round($this->time_seconds / $this->total_questions, 1);
    }

    /**
     * Scope to filter by student
     */
    public function scopeForStudent($query, int $studentId)
    {
        return $query->where('student_id', $studentId);
    }

    /**
     * Scope to filter by game
     */
    public function scopeForGame($query, int $gameId)
    {
        return $query->where('game_id', $gameId);
    }

    /**
     * Scope to get only passed attempts
     */
    public function scopePassed($query)
    {
        return $query->where('passed', true);
    }

    /**
     * Scope to get recent attempts
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('played_at', '>=', now()->subDays($days));
    }
}
