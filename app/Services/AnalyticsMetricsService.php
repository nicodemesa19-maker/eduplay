<?php

namespace App\Services;

use App\Models\{User, Game, StudentGameProgress, StudentAnalytic};
use Carbon\Carbon;
use Illuminate\Support\{Collection, Facades\DB};

/**
 * Single source of truth for student analytics metrics.
 * 
 * Used by both:
 * - Teacher dashboard (via AJAX API)
 * - Export workbooks (CSV/Excel generation)
 * 
 * Ensures consistent calculations across all views.
 */
class AnalyticsMetricsService
{
    private array $config;
    private string $timezone;
    
    public function __construct()
    {
        $this->config = config('analytics.thresholds');
        $this->timezone = config('analytics.school_timezone');
    }
    
    /**
     * Compute all metrics for a single student.
     * 
     * @param User $student The student to analyze
     * @param Carbon $referenceDate The "as of" date for calculations (export date or today)
     * @param Carbon|null $windowStart Optional start date for activity window
     * @param Carbon|null $windowEnd Optional end date for activity window
     * @return array Complete metrics array
     */
    public function computeStudentMetrics(
        User $student,
        Carbon $referenceDate,
        ?Carbon $windowStart = null,
        ?Carbon $windowEnd = null
    ): array {
        // Get all progress and analytics data
        $progress = $this->getProgressData($student->id);
        $analytics = $this->getAnalyticsData($student->id, $windowStart, $windowEnd);
        $allTimeAnalytics = $this->getAllTimeAnalytics($student->id);
        
        // Compute individual metrics
        $completion = $this->computeCompletion($progress);
        $mastery = $this->computeMastery($progress);
        $weakLevels = $this->computeWeakLevels($progress);
        $inactivity = $this->computeInactivity($allTimeAnalytics, $referenceDate);
        $streak = $this->computeStreak($allTimeAnalytics, $referenceDate);
        $activityWindow = $this->computeActivityWindow($analytics, $referenceDate);
        $status = $this->computeStatus([
            'progress' => $progress,
            'completion' => $completion,
            'mastery' => $mastery,
            'weak_levels' => $weakLevels,
            'inactivity' => $inactivity,
            'activity_window' => $activityWindow,
        ]);
        
        return [
            // Completion metrics
            'games_played' => $progress->count(),
            'completed_levels' => $completion['total_levels'],
            'total_available_levels' => $completion['total_available'],
            'completion_percentage' => $completion['percentage'],
            'per_game_completion' => $completion['per_game'],
            
            // Mastery metrics
            'overall_mastery' => $mastery['overall'],
            'per_game_mastery' => $mastery['per_game'],
            'weak_levels_count' => $weakLevels['count'],
            'weak_levels_detail' => $weakLevels['detail'],
            
            // Activity metrics
            'last_active_date' => $inactivity['last_active'],
            'days_inactive' => $inactivity['days'],
            'never_played' => $inactivity['never_played'],
            'current_streak' => $streak['current'],
            'longest_streak' => $streak['longest'],
            
            // Window metrics (last 7/14 days)
            'active_days_this_week' => $activityWindow['active_days_week'],
            'active_days_prev_week' => $activityWindow['active_days_prev'],
            'levels_this_week' => $activityWindow['levels_week'],
            'levels_prev_week' => $activityWindow['levels_prev'],
            'minutes_this_week' => $activityWindow['minutes_week'],
            
            // Status
            'status' => $status['status'],
            'status_reason' => $status['reason'],
            'status_label' => config('analytics.status_labels')[$status['status']] ?? $status['status'],
            
            // Metadata
            'reference_date' => $referenceDate->toDateString(),
        ];
    }
    
    /**
     * Get progress data for student (deduplicated).
     */
    private function getProgressData(int $studentId): Collection
    {
        return StudentGameProgress::with('game')
            ->where('student_id', $studentId)
            ->get()
            ->map(function($progress) {
                $levelScores = $this->normalizeLevelScores($progress->level_scores);
                $scores = array_values($levelScores);
                
                return (object)[
                    'game_id' => $progress->game_id,
                    'game_name' => $progress->game->name ?? 'Unknown',
                    'total_levels' => $progress->game->total_levels ?? 0,
                    'current_level' => $progress->current_level,
                    'level_scores' => $levelScores,
                    'completed_levels' => count($levelScores),
                    'avg_score' => !empty($scores) ? round(array_sum($scores) / count($scores)) : null,
                ];
            });
    }
    
    /**
     * Get analytics data for time window.
     */
    private function getAnalyticsData(int $studentId, ?Carbon $start, ?Carbon $end): Collection
    {
        $query = StudentAnalytic::where('student_id', $studentId);
        
        if ($start) {
            $query->where('date', '>=', $start->toDateString());
        }
        if ($end) {
            $query->where('date', '<=', $end->toDateString());
        }
        
        return $query->orderBy('date', 'desc')->get();
    }
    
    /**
     * Get all-time analytics (for inactivity and streaks).
     */
    private function getAllTimeAnalytics(int $studentId): Collection
    {
        return StudentAnalytic::where('student_id', $studentId)
            ->where(function($q) {
                $q->where('levels_completed', '>', 0)
                  ->orWhere('minutes_played', '>', 0)
                  ->orWhere('points_earned', '>', 0);
            })
            ->orderBy('date', 'desc')
            ->get();
    }
    
    /**
     * Normalize level_scores to array (handle JSON string or array).
     */
    private function normalizeLevelScores($levelScores): array
    {
        if (is_array($levelScores)) {
            return $levelScores;
        }
        
        if (is_string($levelScores)) {
            $decoded = json_decode($levelScores, true);
            return is_array($decoded) ? $decoded : [];
        }
        
        return [];
    }
    
    /**
     * Compute completion metrics.
     */
    private function computeCompletion(Collection $progress): array
    {
        $totalCompleted = $progress->sum('completed_levels');
        $totalAvailable = $progress->sum('total_levels');
        
        $perGame = $progress->mapWithKeys(function($p) {
            $pct = $p->total_levels > 0 
                ? round(($p->completed_levels / $p->total_levels) * 100, 1)
                : 0;
            
            return [$p->game_id => [
                'game_name' => $p->game_name,
                'completed' => $p->completed_levels,
                'total' => $p->total_levels,
                'percentage' => $pct,
            ]];
        })->toArray();
        
        $overallPct = $totalAvailable > 0
            ? round(($totalCompleted / $totalAvailable) * 100, 1)
            : 0;
        
        return [
            'total_levels' => $totalCompleted,
            'total_available' => $totalAvailable,
            'percentage' => $overallPct,
            'per_game' => $perGame,
        ];
    }
    
    /**
     * Compute mastery (weighted by levels played).
     */
    private function computeMastery(Collection $progress): array
    {
        $totalWeightedScore = 0;
        $totalLevels = 0;
        
        $perGame = [];
        
        foreach ($progress as $p) {
            if ($p->avg_score !== null && $p->completed_levels > 0) {
                $totalWeightedScore += $p->avg_score * $p->completed_levels;
                $totalLevels += $p->completed_levels;
            }
            
            $perGame[$p->game_id] = [
                'game_name' => $p->game_name,
                'mastery' => $p->avg_score,
                'levels_played' => $p->completed_levels,
                'level_scores' => $p->level_scores, // Include level scores for UI
            ];
        }
        
        $overallMastery = $totalLevels > 0
            ? round($totalWeightedScore / $totalLevels)
            : null;
        
        return [
            'overall' => $overallMastery,
            'per_game' => $perGame,
        ];
    }
    
    /**
     * Compute weak levels (score < support threshold).
     */
    private function computeWeakLevels(Collection $progress): array
    {
        $threshold = $this->config['mastery_needs_support'];
        $weakLevels = [];
        $count = 0;
        
        foreach ($progress as $p) {
            foreach ($p->level_scores as $level => $score) {
                if ($score < $threshold) {
                    $weakLevels[] = [
                        'game_id' => $p->game_id,
                        'game_name' => $p->game_name,
                        'level' => $level,
                        'score' => $score,
                    ];
                    $count++;
                }
            }
        }
        
        return [
            'count' => $count,
            'detail' => $weakLevels,
        ];
    }
    
    /**
     * Compute inactivity from all-time analytics.
     * Uses calendar days in school timezone.
     */
    private function computeInactivity(Collection $analytics, Carbon $referenceDate): array
    {
        if ($analytics->isEmpty()) {
            return [
                'never_played' => true,
                'last_active' => null,
                'days' => null,
            ];
        }
        
        $lastActiveStr = $analytics->first()->date;
        
        // Convert both dates to school timezone and start of day
        $refDate = Carbon::parse($referenceDate)
            ->setTimezone($this->timezone)
            ->startOfDay();
        
        $lastDate = Carbon::parse($lastActiveStr)
            ->setTimezone($this->timezone)
            ->startOfDay();
        
        // Use absolute diff to get positive integer
        $daysDiff = (int) $refDate->diffInDays($lastDate, true);
        
        return [
            'never_played' => false,
            'last_active' => $lastActiveStr,
            'days' => $daysDiff,
        ];
    }
    
    /**
     * Compute streaks from all-time analytics.
     * Streak only counts if most recent activity is today or yesterday.
     */
    private function computeStreak(Collection $analytics, Carbon $referenceDate): array
    {
        if ($analytics->isEmpty()) {
            return ['current' => 0, 'longest' => 0];
        }
        
        $today = Carbon::parse($referenceDate)
            ->setTimezone($this->timezone)
            ->startOfDay();
        $yesterday = $today->copy()->subDay();
        
        // Get dates as Carbon instances
        $dates = $analytics->pluck('date')
            ->map(fn($d) => Carbon::parse($d)->setTimezone($this->timezone)->startOfDay())
            ->unique(fn($d) => $d->toDateString())
            ->values()
            ->toArray();
        
        if (empty($dates)) {
            return ['current' => 0, 'longest' => 0];
        }
        
        // Check if most recent is today or yesterday
        $mostRecent = $dates[0];
        $maxGapDays = $this->config['streak_max_gap_days'];
        
        if (!$mostRecent->equalTo($today) && !$mostRecent->equalTo($yesterday)) {
            // Streak broken - too old
            $currentStreak = 0;
        } else {
            // Count consecutive days backwards
            $currentStreak = 1;
            for ($i = 1; $i < count($dates); $i++) {
                $expected = $dates[$i - 1]->copy()->subDay();
                if ($dates[$i]->equalTo($expected)) {
                    $currentStreak++;
                } else {
                    break; // Gap found
                }
            }
        }
        
        // Calculate longest streak (all-time)
        $longestStreak = 1;
        $tempStreak = 1;
        
        for ($i = 1; $i < count($dates); $i++) {
            $expected = $dates[$i - 1]->copy()->subDay();
            if ($dates[$i]->equalTo($expected)) {
                $tempStreak++;
                $longestStreak = max($longestStreak, $tempStreak);
            } else {
                $tempStreak = 1;
            }
        }
        
        return [
            'current' => $currentStreak,
            'longest' => max($longestStreak, $currentStreak),
        ];
    }
    
    /**
     * Compute activity metrics for time window.
     */
    private function computeActivityWindow(Collection $analytics, Carbon $referenceDate): array
    {
        $today = Carbon::parse($referenceDate)->setTimezone($this->timezone)->startOfDay();
        
        $thisWeek = $analytics->filter(function($a) use ($today) {
            $date = Carbon::parse($a->date)->setTimezone($this->timezone)->startOfDay();
            $daysAgo = $today->diffInDays($date, true);
            return $daysAgo >= 0 && $daysAgo < 7;
        });
        
        $prevWeek = $analytics->filter(function($a) use ($today) {
            $date = Carbon::parse($a->date)->setTimezone($this->timezone)->startOfDay();
            $daysAgo = $today->diffInDays($date, true);
            return $daysAgo >= 7 && $daysAgo < 14;
        });
        
        $activeDaysWeek = $thisWeek->filter(fn($a) => 
            $a->levels_completed > 0 || $a->minutes_played > 0
        )->count();
        
        $activeDaysPrev = $prevWeek->filter(fn($a) => 
            $a->levels_completed > 0 || $a->minutes_played > 0
        )->count();
        
        return [
            'active_days_week' => $activeDaysWeek,
            'active_days_prev' => $activeDaysPrev,
            'levels_week' => $thisWeek->sum('levels_completed'),
            'levels_prev' => $prevWeek->sum('levels_completed'),
            'minutes_week' => $thisWeek->sum('minutes_played'),
            'minutes_prev' => $prevWeek->sum('minutes_played'),
        ];
    }
    
    /**
     * Compute student status based on all metrics.
     */
    private function computeStatus(array $data): array
    {
        $progress = $data['progress'];
        $completion = $data['completion'];
        $mastery = $data['mastery'];
        $weakLevels = $data['weak_levels'];
        $inactivity = $data['inactivity'];
        $window = $data['activity_window'];
        
        $completedLevels = $completion['total_levels'];
        $masteryScore = $mastery['overall'];
        $daysInactive = $inactivity['days'];
        $weakCount = $weakLevels['count'];
        $activeDaysWeek = $window['active_days_week'];
        $levelsThisWeek = $window['levels_week'];
        $levelsPrevWeek = $window['levels_prev'];
        
        // Priority 1: Never started
        if ($progress->isEmpty()) {
            return [
                'status' => 'never_started',
                'reason' => 'Has not played any game yet',
            ];
        }
        
        // Priority 2: Not enough data
        if ($completedLevels < $this->config['min_data_levels']) {
            $levelWord = $completedLevels === 1 ? 'level' : 'levels';
            return [
                'status' => 'not_enough_data',
                'reason' => "Only {$completedLevels} {$levelWord} completed",
            ];
        }
        
        // Priority 3: Inactive
        if ($daysInactive !== null && $daysInactive >= $this->config['inactive_days']) {
            $dayWord = $daysInactive === 1 ? 'day' : 'days';
            return [
                'status' => 'inactive',
                'reason' => "No play for {$daysInactive} {$dayWord}",
            ];
        }
        
        // Priority 4: Needs encouragement
        $needsSupport = $masteryScore !== null && $masteryScore < $this->config['mastery_needs_support'];
        $tooManyWeak = $weakCount >= $this->config['weak_levels_threshold'];
        
        if ($needsSupport || $tooManyWeak) {
            $parts = [];
            if ($needsSupport) {
                $parts[] = "Low average: {$masteryScore}%";
            }
            if ($tooManyWeak) {
                $weakWord = $weakCount === 1 ? 'level' : 'levels';
                $parts[] = "{$weakCount} weak {$weakWord}";
            }
            return [
                'status' => 'needs_encouragement',
                'reason' => implode(' · ', $parts),
            ];
        }
        
        // Priority 5: Slowing down
        if ($levelsPrevWeek >= 2 && $levelsThisWeek < ($levelsPrevWeek * $this->config['slowdown_ratio'])) {
            $thisWord = $levelsThisWeek === 1 ? 'level' : 'levels';
            $prevWord = $levelsPrevWeek === 1 ? 'level' : 'levels';
            return [
                'status' => 'slowing_down',
                'reason' => "{$levelsThisWeek} {$thisWord} this week, {$levelsPrevWeek} {$prevWord} last week",
            ];
        }
        
        // Priority 6: On track
        if ($activeDaysWeek >= $this->config['min_activity_on_track'] && 
            $masteryScore !== null && 
            $masteryScore >= $this->config['mastery_needs_support']) {
            $dayWord = $activeDaysWeek === 1 ? 'day' : 'days';
            return [
                'status' => 'on_track',
                'reason' => "{$masteryScore}% average · Active {$activeDaysWeek} {$dayWord} this week",
            ];
        }
        
        // Priority 7: Low activity (fallback)
        return [
            'status' => 'low_activity',
            'reason' => "Played before but not recently" . ($masteryScore ? " · {$masteryScore}% average" : ""),
        ];
    }
}
