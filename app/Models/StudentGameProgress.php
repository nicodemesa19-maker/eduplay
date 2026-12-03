<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $student_id
 * @property int $game_id
 * @property int $current_level
 * @property int $high_score
 * @property array|null $level_scores
 * @property float $avg_score
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $student
 * @property-read \App\Models\Game $game
 */
class StudentGameProgress extends Model
{
    protected $fillable = ['student_id', 'game_id', 'current_level', 'high_score', 'level_scores'];

    protected $casts = [
        'level_scores' => 'array',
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
     * Average score across all played levels.
     * Fairer comparison metric than high_score (sum), because a student
     * who has played 12 levels will not automatically outrank one who has
     * played 5 but scored better on each level.
     */
    public function getAvgScoreAttribute(): float
    {
        $scores = $this->level_scores;
        
        // Handle case where level_scores might be a string
        if (is_string($scores)) {
            $scores = json_decode($scores, true);
        }
        
        // Check if scores is empty or not an array
        if (empty($scores) || !is_array($scores)) {
            return 0.0;
        }
        
        return round(array_sum($scores) / count($scores), 1);
    }
    
    /**
     * Merge duplicate progress records for a student+game pair.
     * 
     * Strategy:
     * - Union all level_scores keys across duplicates
     * - For each level, take the highest score
     * - Take the highest current_level
     * - Keep the oldest record (smallest ID)
     * - Delete all duplicates
     * 
     * @param int $studentId
     * @param int $gameId
     * @return StudentGameProgress The merged record
     */
    public static function mergeDuplicates(int $studentId, int $gameId): StudentGameProgress
    {
        return DB::transaction(function() use ($studentId, $gameId) {
            // Lock and fetch all duplicate records
            $records = self::where('student_id', $studentId)
                ->where('game_id', $gameId)
                ->lockForUpdate()
                ->orderBy('id')
                ->get();
            
            if ($records->count() <= 1) {
                return $records->first();
            }
            
            // Merge level_scores: take highest score per level
            $mergedScores = [];
            
            foreach ($records as $record) {
                $scores = is_array($record->level_scores) 
                    ? $record->level_scores 
                    : (json_decode($record->level_scores, true) ?? []);
                
                foreach ($scores as $level => $score) {
                    $levelKey = (string)$level; // Ensure string key
                    $mergedScores[$levelKey] = max($mergedScores[$levelKey] ?? 0, (int)$score);
                }
            }
            
            // Take highest current_level across all records
            $maxLevel = $records->max('current_level');
            
            // Keep the oldest record (first by ID)
            $keep = $records->first();
            
            // Update with merged data
            $keep->level_scores = $mergedScores;
            $keep->current_level = $maxLevel;
            $keep->high_score = !empty($mergedScores) ? max($mergedScores) : 0;
            $keep->save();
            
            // Delete all duplicates
            if ($records->count() > 1) {
                self::where('student_id', $studentId)
                    ->where('game_id', $gameId)
                    ->where('id', '!=', $keep->id)
                    ->delete();
            }
            
            return $keep->fresh();
        });
    }
    
    /**
     * Check if duplicates exist for a student+game pair.
     */
    public static function hasDuplicates(int $studentId, int $gameId): bool
    {
        return self::where('student_id', $studentId)
            ->where('game_id', $gameId)
            ->count() > 1;
    }
}