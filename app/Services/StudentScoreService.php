<?php

namespace App\Services;

use App\Models\StudentGameProgress;
use App\Models\StudentGameAttempt;
use App\Models\Game;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Service for calculating student scores, progress, and mastery.
 * Replaces average-only scoring with more meaningful metrics.
 */
class StudentScoreService
{
    /**
     * Get best score per game for a student.
     * Returns collection keyed by game_id with best score data.
     */
    public function getBestScoresPerGame(int $studentId): Collection
    {
        $progress = StudentGameProgress::where('student_id', $studentId)
            ->with('game')
            ->get();

        return $progress->mapWithKeys(function ($p) {
            $levelScores = is_array($p->level_scores) ? $p->level_scores : (json_decode($p->level_scores, true) ?? []);
            $bestScore = !empty($levelScores) ? max($levelScores) : 0;

            return [$p->game_id => [
                'game_id' => $p->game_id,
                'game_name' => $p->game->name,
                'game_display_name' => $p->game->display_name,
                'best_score' => $bestScore,
                'current_level' => $p->current_level,
                'total_levels' => $p->game->total_levels,
            ]];
        });
    }

    /**
     * Get stars earned per game based on best scores.
     * Returns collection keyed by game_id with star count (0-3).
     */
    public function getStarsPerGame(int $studentId): Collection
    {
        $bestScores = $this->getBestScoresPerGame($studentId);
        $thresholds = config('scoring.stars');

        return $bestScores->mapWithKeys(function ($data) use ($thresholds) {
            $score = $data['best_score'];
            $stars = 0;

            if ($score >= $thresholds['three']) {
                $stars = 3;
            } elseif ($score >= $thresholds['two']) {
                $stars = 2;
            } elseif ($score >= $thresholds['one']) {
                $stars = 1;
            }

            return [$data['game_id'] => [
                'stars' => $stars,
                'score' => $score,
                'game_id' => $data['game_id'],
                'game_name' => $data['game_name'],
            ]];
        });
    }

    /**
     * Get attempt counts per game.
     */
    public function getAttemptsCountPerGame(int $studentId): Collection
    {
        return StudentGameAttempt::where('student_id', $studentId)
            ->select('game_id', DB::raw('COUNT(*) as total_attempts'), DB::raw('SUM(CASE WHEN passed THEN 1 ELSE 0 END) as passed_attempts'))
            ->groupBy('game_id')
            ->get()
            ->keyBy('game_id');
    }

    /**
     * Get progress chart data (score per attempt over time) for a game.
     * Returns array of ['date', 'score', 'passed'] sorted by date.
     */
    public function getProgressChartData(int $studentId, int $gameId, int $limit = 50): array
    {
        return StudentGameAttempt::where('student_id', $studentId)
            ->where('game_id', $gameId)
            ->orderBy('played_at', 'asc')
            ->limit($limit)
            ->get(['score', 'passed', 'played_at'])
            ->map(fn($attempt) => [
                'date' => $attempt->played_at->format('M j'),
                'score' => $attempt->score,
                'passed' => $attempt->passed,
                'timestamp' => $attempt->played_at->timestamp,
            ])
            ->toArray();
    }

    /**
     * Get accuracy percentage for a student across all games or specific game.
     * Returns null if question data not available.
     * 
     * @param int $studentId
     * @param int|null $gameId If null, returns overall accuracy across all games
     * @return float|null Accuracy percentage (0-100) or null if no data
     */
    public function getAccuracy(int $studentId, ?int $gameId = null): ?float
    {
        $query = StudentGameAttempt::where('student_id', $studentId)
            ->whereNotNull('correct_count')
            ->whereNotNull('total_questions');

        if ($gameId) {
            $query->where('game_id', $gameId);
        }

        $totals = $query->selectRaw('SUM(correct_count) as total_correct, SUM(total_questions) as total_questions')
            ->first();

        if (!$totals || $totals->total_questions === 0) {
            return null;
        }

        return round(($totals->total_correct / $totals->total_questions) * 100, 1);
    }

    /**
     * Get accuracy per game for a student.
     * Returns collection keyed by game_id.
     */
    public function getAccuracyPerGame(int $studentId): Collection
    {
        $games = Game::all()->keyBy('id');

        $accuracies = StudentGameAttempt::where('student_id', $studentId)
            ->whereNotNull('correct_count')
            ->whereNotNull('total_questions')
            ->select('game_id', DB::raw('SUM(correct_count) as total_correct'), DB::raw('SUM(total_questions) as total_questions'))
            ->groupBy('game_id')
            ->get();

        return $accuracies->mapWithKeys(function ($data) use ($games) {
            $accuracy = $data->total_questions > 0 
                ? round(($data->total_correct / $data->total_questions) * 100, 1) 
                : null;

            return [$data->game_id => [
                'game_id' => $data->game_id,
                'game_name' => $games[$data->game_id]->name ?? 'Unknown',
                'accuracy' => $accuracy,
                'total_questions' => $data->total_questions,
            ]];
        });
    }

    /**
     * Get mastery level for a student on a game.
     * Falls back to level_scores if no attempts exist.
     * 
     * @return array ['level' => string, 'score' => float, 'source' => 'attempt'|'level_scores']
     */
    public function getMasteryLevel(int $studentId, int $gameId): array
    {
        $thresholds = config('scoring.mastery');

        // Try to get latest attempt first
        $latestAttempt = StudentGameAttempt::where('student_id', $studentId)
            ->where('game_id', $gameId)
            ->orderBy('played_at', 'desc')
            ->first();

        if ($latestAttempt) {
            $score = $latestAttempt->accuracy ?? $latestAttempt->score;
            $level = $this->determineMasteryLevel($score, $thresholds);

            return [
                'level' => $level,
                'score' => $score,
                'source' => 'attempt',
                'metric' => $latestAttempt->accuracy !== null ? 'accuracy' : 'score',
            ];
        }

        // Fallback to level_scores (best score from legacy data)
        $progress = StudentGameProgress::where('student_id', $studentId)
            ->where('game_id', $gameId)
            ->first();

        if ($progress) {
            $levelScores = is_array($progress->level_scores) 
                ? $progress->level_scores 
                : (json_decode($progress->level_scores, true) ?? []);
            
            $bestScore = !empty($levelScores) ? max($levelScores) : 0;
            $level = $this->determineMasteryLevel($bestScore, $thresholds);

            return [
                'level' => $level,
                'score' => $bestScore,
                'source' => 'level_scores',
                'metric' => 'score',
            ];
        }

        // No data at all
        return [
            'level' => 'not_started',
            'score' => 0,
            'source' => 'none',
            'metric' => 'score',
        ];
    }

    /**
     * Determine mastery level from a score.
     */
    private function determineMasteryLevel(float $score, array $thresholds): string
    {
        if ($score >= $thresholds['mastered']) {
            return 'mastered';
        } elseif ($score >= $thresholds['developing']) {
            return 'developing';
        } else {
            return 'needs_practice';
        }
    }

    /**
     * Get improvement: compare latest score with first score for a game.
     * Returns null if fewer than 2 attempts.
     */
    public function getImprovement(int $studentId, int $gameId): ?array
    {
        $attempts = StudentGameAttempt::where('student_id', $studentId)
            ->where('game_id', $gameId)
            ->orderBy('played_at', 'asc')
            ->get(['score', 'played_at']);

        if ($attempts->count() < 2) {
            return null;
        }

        $firstScore = $attempts->first()->score;
        $latestScore = $attempts->last()->score;
        $change = $latestScore - $firstScore;
        $percentChange = $firstScore > 0 ? round(($change / $firstScore) * 100, 1) : 0;

        return [
            'first_score' => $firstScore,
            'latest_score' => $latestScore,
            'change' => $change,
            'percent_change' => $percentChange,
            'improved' => $change > 0,
            'attempts_count' => $attempts->count(),
        ];
    }

    /**
     * Get average time per question for a student on a game.
     * Returns average time per attempt if total_questions is not available.
     */
    public function getAverageTime(int $studentId, int $gameId): ?array
    {
        $attempts = StudentGameAttempt::where('student_id', $studentId)
            ->where('game_id', $gameId)
            ->whereNotNull('time_seconds')
            ->get();

        if ($attempts->isEmpty()) {
            return null;
        }

        // Check if we have question-level data
        $hasQuestionData = $attempts->whereNotNull('total_questions')->where('total_questions', '>', 0)->isNotEmpty();

        if ($hasQuestionData) {
            // Calculate average time per question
            $totalTime = 0;
            $totalQuestions = 0;

            foreach ($attempts as $attempt) {
                if ($attempt->total_questions > 0) {
                    $totalTime += $attempt->time_seconds;
                    $totalQuestions += $attempt->total_questions;
                }
            }

            $avgTimePerQuestion = $totalQuestions > 0 ? round($totalTime / $totalQuestions, 1) : 0;

            return [
                'average' => $avgTimePerQuestion,
                'unit' => 'per_question',
                'label' => 'sec/question',
            ];
        } else {
            // Fall back to average time per attempt
            $avgTimePerAttempt = round($attempts->avg('time_seconds'), 1);

            return [
                'average' => $avgTimePerAttempt,
                'unit' => 'per_attempt',
                'label' => 'sec/attempt',
            ];
        }
    }

    /**
     * Get students who need help in a classroom.
     * Returns students with 'needs_practice' mastery level.
     */
    public function getStudentsNeedingHelp(int $classroomId, ?int $gameId = null): Collection
    {
        $thresholds = config('scoring.mastery');
        
        // Get all students in classroom
        $students = User::where('role', 'student')
            ->whereHas('classrooms', fn($q) => $q->where('classroom_id', $classroomId))
            ->get();

        return $students->filter(function ($student) use ($gameId, $thresholds) {
            if ($gameId) {
                $mastery = $this->getMasteryLevel($student->id, $gameId);
                return $mastery['level'] === 'needs_practice' && $mastery['source'] !== 'none';
            } else {
                // Check overall performance across all games
                $progress = StudentGameProgress::where('student_id', $student->id)->get();
                
                if ($progress->isEmpty()) {
                    return false;
                }

                $avgScore = $progress->map(function ($p) {
                    $levelScores = is_array($p->level_scores) ? $p->level_scores : (json_decode($p->level_scores, true) ?? []);
                    return !empty($levelScores) ? max($levelScores) : 0;
                })->filter(fn($s) => $s > 0)->avg();

                return $avgScore < $thresholds['developing'];
            }
        })->values();
    }

    /**
     * Get class average for a game (naturally an average metric).
     */
    public function getClassAverage(int $classroomId, int $gameId): float
    {
        $students = User::where('role', 'student')
            ->whereHas('classrooms', fn($q) => $q->where('classroom_id', $classroomId))
            ->pluck('id');

        $bestScores = collect();

        foreach ($students as $studentId) {
            $progress = StudentGameProgress::where('student_id', $studentId)
                ->where('game_id', $gameId)
                ->first();

            if ($progress) {
                $levelScores = is_array($progress->level_scores) 
                    ? $progress->level_scores 
                    : (json_decode($progress->level_scores, true) ?? []);
                
                if (!empty($levelScores)) {
                    $bestScores->push(max($levelScores));
                }
            }
        }

        return $bestScores->isNotEmpty() ? round($bestScores->avg(), 1) : 0;
    }
}
