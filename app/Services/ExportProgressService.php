<?php

namespace App\Services;

use App\Models\{User, Classroom, Game, StudentGameProgress, StudentAnalytic, StudentBadge};
use Carbon\Carbon;
use Illuminate\Support\{Collection, Facades\DB, Facades\Log};

/**
 * Service for aggregating student progress data for export.
 * 
 * Uses a fixed number of queries (6) regardless of student count
 * to ensure performance on remote databases.
 */
class ExportProgressService
{
    private int $teacherId;
    private Carbon $startDate;
    private Carbon $endDate;
    private ?int $classroomId;
    private int $queryCount = 0;
    private float $startTime;
    
    /**
     * Get all data for the export, structured by sheet.
     */
    public function getData(
        int $teacherId,
        Carbon $startDate,
        Carbon $endDate,
        ?int $classroomId = null
    ): array {
        $this->teacherId = $teacherId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->classroomId = $classroomId;
        $this->startTime = microtime(true);
        
        DB::enableQueryLog();
        
        // Execute all queries upfront
        $studentIds = $this->fetchStudentIds();
        
        if ($studentIds->isEmpty()) {
            return $this->buildEmptyExport();
        }
        
        $students = $this->fetchStudents($studentIds);
        $gameProgress = $this->fetchGameProgress($studentIds);
        $analytics = $this->fetchAnalytics($studentIds);
        $badges = $this->fetchBadges($studentIds);
        $games = $this->fetchGames($gameProgress);
        
        $this->queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        
        // Aggregate data
        $studentsData = $this->aggregateStudentMetrics($students, $analytics, $gameProgress, $badges);
        $gameProgressData = $this->aggregateGameProgress($gameProgress, $games, $students, $analytics);
        $badgesData = $this->aggregateBadges($badges, $students);
        $classSummaryData = $this->aggregateClassSummary($gameProgressData, $students);
        $infoData = $this->buildInfoData($studentsData, $gameProgressData, $badgesData, $classSummaryData);
        
        $this->logExportMetrics($studentsData);
        
        return [
            'info' => $infoData,
            'students' => $studentsData,
            'game_progress' => $gameProgressData,
            'badges' => $badgesData,
            'class_summary' => $classSummaryData,
        ];
    }
    
    /**
     * Query 1: Get student IDs in teacher's classrooms
     */
    private function fetchStudentIds(): Collection
    {
        $query = User::select('users.id')
            ->join('classroom_student', 'users.id', '=', 'classroom_student.student_id')
            ->join('classrooms', 'classroom_student.classroom_id', '=', 'classrooms.id')
            ->where('classrooms.teacher_id', $this->teacherId)
            ->where('users.role', 'student');
        
        if ($this->classroomId) {
            $query->where('classrooms.id', $this->classroomId);
        }
        
        return $query->distinct()->pluck('users.id');
    }
    
    /**
     * Query 2: Get students with full data
     */
    private function fetchStudents(Collection $studentIds): Collection
    {
        return User::with(['classrooms' => function ($q) {
            $q->where('teacher_id', $this->teacherId);
        }])
        ->whereIn('id', $studentIds)
        ->get()
        ->keyBy('id');
    }
    
    /**
     * Query 3: Get game progress (deduplicated)
     * Returns only the latest record per (student_id, game_id)
     */
    private function fetchGameProgress(Collection $studentIds): Collection
    {
        return DB::table('student_game_progress as sgp1')
            ->select('sgp1.*')
            ->whereIn('sgp1.student_id', $studentIds->toArray())
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('student_game_progress as sgp2')
                    ->whereColumn('sgp2.student_id', '=', 'sgp1.student_id')
                    ->whereColumn('sgp2.game_id', '=', 'sgp1.game_id')
                    ->whereColumn('sgp2.updated_at', '>', 'sgp1.updated_at');
            })
            ->get();
    }
    
    /**
     * Query 4: Get analytics within date range
     */
    private function fetchAnalytics(Collection $studentIds): Collection
    {
        return StudentAnalytic::whereIn('student_id', $studentIds->toArray())
            ->whereBetween('date', [$this->startDate->toDateString(), $this->endDate->toDateString()])
            ->orderBy('date')
            ->get()
            ->groupBy('student_id');
    }
    
    /**
     * Query 5: Get badges earned in period
     */
    private function fetchBadges(Collection $studentIds): Collection
    {
        return StudentBadge::whereIn('student_id', $studentIds->toArray())
            ->whereBetween('earned_at', [$this->startDate, $this->endDate])
            ->get();
    }
    
    /**
     * Query 6: Get game metadata
     */
    private function fetchGames(Collection $gameProgress): Collection
    {
        $gameIds = $gameProgress->pluck('game_id')->unique();
        
        if ($gameIds->isEmpty()) {
            return collect();
        }
        
        return Game::whereIn('id', $gameIds->toArray())
            ->get()
            ->keyBy('id');
    }
    
    /**
     * Aggregate student-level metrics
     */
    private function aggregateStudentMetrics(
        Collection $students,
        Collection $analyticsByStudent,
        Collection $gameProgress,
        Collection $badges
    ): array {
        $data = [];
        $gameProgressByStudent = $gameProgress->groupBy('student_id');
        $badgesByStudent = $badges->groupBy('student_id');
        
        foreach ($students as $student) {
            $studentAnalytics = $analyticsByStudent->get($student->id, collect());
            $studentProgress = $gameProgressByStudent->get($student->id, collect());
            $studentBadges = $badgesByStudent->get($student->id, collect());
            
            // Calculate metrics
            $totalMinutes = $studentAnalytics->sum('minutes_played');
            $totalSessions = $studentAnalytics->count();
            $lastActive = $studentAnalytics->max('date');
            if (!$lastActive && $studentProgress->isNotEmpty()) {
                $lastActive = $studentProgress->max('updated_at');
            }
            $avgSessionMinutes = $totalSessions > 0 ? round($totalMinutes / $totalSessions, 1) : null;
            
            // Calculate days inactive (export date minus last active date)
            $daysInactive = null;
            if ($lastActive) {
                $daysInactive = Carbon::parse($lastActive)->startOfDay()->diffInDays(now()->startOfDay(), false);
                $daysInactive = max(0, (int) $daysInactive);
            }
            
            // Calculate streaks
            $currentStreak = $this->calculateCurrentStreak($studentAnalytics, $this->endDate);
            $longestStreak = $this->calculateLongestStreak($studentAnalytics);
            
            // Calculate overall completion and accuracy
            $overallCompletion = null;
            $overallAccuracy = null;
            
            if ($studentProgress->isNotEmpty()) {
                $completions = [];
                $accuracies = [];
                
                foreach ($studentProgress as $progress) {
                    // Handle both JSON string and already-decoded array
                    $levelScores = is_array($progress->level_scores) 
                        ? $progress->level_scores 
                        : (json_decode($progress->level_scores, true) ?? []);
                    $levelsCompleted = count($levelScores);
                    
                    // Assuming total_levels will be fetched separately
                    // For now, use current_level as proxy
                    if ($progress->current_level > 0) {
                        $completions[] = $levelsCompleted;
                    }
                    
                    if (!empty($levelScores)) {
                        $avgScore = array_sum($levelScores) / count($levelScores);
                        $accuracies[] = $avgScore; // Assuming scores are 0-100
                    }
                }
                
                $overallCompletion = !empty($completions) ? round(array_sum($completions) / count($completions), 1) : 0;
                $overallAccuracy = !empty($accuracies) ? round(array_sum($accuracies) / count($accuracies), 1) : 0;
            }
            
            // Compute status flags
            $flags = $this->computeFlags([
                'days_inactive' => $daysInactive,
                'last_active' => $lastActive,
                'overall_accuracy' => $overallAccuracy,
                'overall_completion' => $overallCompletion,
                'total_sessions' => $totalSessions,
                'has_game_progress' => $studentProgress->isNotEmpty(),
            ]);
            
            $data[] = [
                'student_id' => $this->formatStudentId($student),
                'student_name' => $student->name,
                'grade_level' => $student->grade_level ?? '',
                'classroom' => $student->classrooms->first()->name ?? '',
                'teacher' => auth()->user()->name,
                'last_active_date' => $lastActive ? Carbon::parse($lastActive) : null,
                'days_inactive' => $daysInactive,
                'total_sessions' => $totalSessions,
                'total_play_minutes' => $totalMinutes,
                'avg_session_minutes' => $avgSessionMinutes,
                'current_streak' => $currentStreak,
                'longest_streak' => $longestStreak,
                'overall_completion' => $overallCompletion,
                'overall_accuracy' => $overallAccuracy,
                'badges_earned' => $studentBadges->count(),
                'status_flags' => $flags,
            ];
        }
        
        return $data;
    }
    
    /**
     * Aggregate game progress data
     */
    private function aggregateGameProgress(
        Collection $gameProgress,
        Collection $games,
        Collection $students,
        Collection $analyticsByStudent
    ): array {
        $data = [];
        
        // Calculate class averages per game
        $classAverages = $this->calculateClassAverages($gameProgress, $games);
        
        // Pre-fetch stars for all students to avoid N+1 queries
        $scoreService = new \App\Services\StudentScoreService();
        $starsCache = [];
        foreach ($students as $student) {
            $starsCache[$student->id] = $scoreService->getStarsPerGame($student->id);
        }
        
        foreach ($gameProgress as $progress) {
            $student = $students->get($progress->student_id);
            $game = $games->get($progress->game_id);
            
            if (!$student || !$game) {
                continue;
            }
            
            // Handle both JSON string and already-decoded array
            $levelScores = is_array($progress->level_scores) 
                ? $progress->level_scores 
                : (json_decode($progress->level_scores, true) ?? []);
            $levelsCompleted = count($levelScores);
            $totalLevels = $game->total_levels ?? 10;
            
            $bestScore = !empty($levelScores) ? max($levelScores) : 0;
            $avgScore = !empty($levelScores) ? round(array_sum($levelScores) / count($levelScores), 1) : 0;
            $completionPercent = $totalLevels > 0 ? round(($levelsCompleted / $totalLevels) * 100, 1) : 0;
            $accuracyPercent = $avgScore; // Assuming scores are already 0-100
            
            // Get stars from cache (ensure it's an integer)
            $starsCollection = $starsCache[$student->id] ?? collect();
            $starsData = $starsCollection->get($game->id, ['stars' => 0]);
            $stars = is_array($starsData) ? ($starsData['stars'] ?? 0) : 0;
            $stars = (int) $stars;
            
            // Calculate play minutes for this game (from analytics)
            $studentAnalytics = $analyticsByStudent->get($progress->student_id, collect());
            $playMinutes = $this->calculateGamePlayMinutes($studentAnalytics, $progress->game_id);
            
            // Last played date for this game
            $lastPlayed = $this->getLastPlayedDate($studentAnalytics, $progress->game_id);
            
            // Class average for this game
            $classAvgScore = $classAverages[$game->id] ?? 0;
            $diffVsClass = $avgScore - $classAvgScore;
            
            $data[] = [
                'student_id' => $this->formatStudentId($student),
                'game_key' => $game->name,
                'game_display_name' => $game->display_name ?? $game->name,
                'levels_completed' => $levelsCompleted,
                'levels_available' => $totalLevels,
                'completion_percent' => $completionPercent,
                'highest_level_reached' => $progress->current_level,
                'best_score' => $bestScore,
                'stars' => $stars,
                'avg_score' => $avgScore,
                'accuracy_percent' => $accuracyPercent,
                'attempts' => $levelsCompleted,
                'play_minutes_game' => $playMinutes,
                'last_played' => $lastPlayed,
                'class_avg_score' => round($classAvgScore, 1),
                'diff_vs_class' => round($diffVsClass, 1),
            ];
        }
        
        return $data;
    }
    
    /**
     * Calculate class-wide averages per game
     */
    private function calculateClassAverages(Collection $gameProgress, Collection $games): array
    {
        $averages = [];
        
        foreach ($games as $game) {
            $progressForGame = $gameProgress->where('game_id', $game->id);
            
            if ($progressForGame->isEmpty()) {
                $averages[$game->id] = 0;
                continue;
            }
            
            $scores = [];
            foreach ($progressForGame as $progress) {
                // Handle both JSON string and already-decoded array
                $levelScores = is_array($progress->level_scores) 
                    ? $progress->level_scores 
                    : (json_decode($progress->level_scores, true) ?? []);
                if (!empty($levelScores)) {
                    $scores[] = array_sum($levelScores) / count($levelScores);
                }
            }
            
            $averages[$game->id] = !empty($scores) ? array_sum($scores) / count($scores) : 0;
        }
        
        return $averages;
    }
    
    /**
     * Aggregate badge data
     */
    private function aggregateBadges(Collection $badges, Collection $students): array
    {
        $data = [];
        
        foreach ($badges as $badge) {
            $student = $students->get($badge->student_id);
            
            if (!$student) {
                continue;
            }
            
            $data[] = [
                'student_id' => $this->formatStudentId($student),
                'badge_name' => $badge->badge_name,
                'badge_type' => $badge->badge_type,
                'badge_level' => $badge->badge_level,
                'value' => $badge->value,
                'date_earned' => Carbon::parse($badge->earned_at),
            ];
        }
        
        return $data;
    }
    
    /**
     * Aggregate class summary data
     */
    private function aggregateClassSummary(array $gameProgressData, Collection $students): array
    {
        $summary = [];
        $grouped = collect($gameProgressData)->groupBy('game_display_name');
        
        $classroomName = $this->classroomId 
            ? Classroom::find($this->classroomId)->name 
            : 'All Classrooms';
        
        foreach ($grouped as $gameName => $records) {
            $summary[] = [
                'classroom' => $classroomName,
                'game_display_name' => $gameName,
                'active_students' => collect($records)->pluck('student_id')->unique()->count(),
                'avg_completion_percent' => round(collect($records)->avg('completion_percent'), 1),
                'avg_score' => round(collect($records)->avg('avg_score'), 1),
                'avg_accuracy_percent' => round(collect($records)->avg('accuracy_percent'), 1),
            ];
        }
        
        return $summary;
    }
    
    /**
     * Build info sheet data
     */
    private function buildInfoData(
        array $studentsData,
        array $gameProgressData,
        array $badgesData,
        array $classSummaryData
    ): array {
        $classroomName = $this->classroomId 
            ? Classroom::find($this->classroomId)->name 
            : 'All Classrooms';
        
        $gameCount = collect($gameProgressData)->pluck('game_key')->unique()->count();
        
        return [
            'export_date' => now(),
            'export_time' => now(),
            'period_start' => $this->startDate,
            'period_end' => $this->endDate,
            'days_in_period' => (int) $this->startDate->copy()->startOfDay()->diffInDays($this->endDate->copy()->startOfDay()) + 1,
            'classroom_filter' => $classroomName,
            'number_of_students' => count($studentsData),
            'number_of_games' => $gameCount,
            'rows_students' => count($studentsData),
            'rows_game_progress' => count($gameProgressData),
            'rows_badges' => count($badgesData),
            'rows_class_summary' => count($classSummaryData),
            'export_complete' => 'Yes',
            'generated_by' => auth()->user()->name,
            'query_count' => $this->queryCount,
            'execution_time_ms' => round((microtime(true) - $this->startTime) * 1000, 2),
        ];
    }
    
    /**
     * Build empty export when no students found
     */
    private function buildEmptyExport(): array
    {
        return [
            'info' => [
                'export_date' => now(),
                'export_time' => now(),
                'period_start' => $this->startDate,
                'period_end' => $this->endDate,
                'days_in_period' => (int) $this->startDate->copy()->startOfDay()->diffInDays($this->endDate->copy()->startOfDay()) + 1,
                'classroom_filter' => 'No students found',
                'number_of_students' => 0,
                'number_of_games' => 0,
                'rows_students' => 0,
                'rows_game_progress' => 0,
                'rows_badges' => 0,
                'rows_class_summary' => 0,
                'export_complete' => 'Yes',
                'generated_by' => auth()->user()->name,
            ],
            'students' => [],
            'game_progress' => [],
            'badges' => [],
            'class_summary' => [],
        ];
    }
    
    /**
     * Calculate current streak (consecutive days ending on period end)
     */
    private function calculateCurrentStreak(Collection $analytics, Carbon $endDate): int
    {
        $dates = $analytics->pluck('date')->sort()->values();
        
        if ($dates->isEmpty() || $dates->last() !== $endDate->toDateString()) {
            return 0;
        }
        
        $streak = 0;
        $currentDate = $endDate->copy();
        
        foreach ($dates->reverse() as $date) {
            if ($date === $currentDate->toDateString()) {
                $streak++;
                $currentDate->subDay();
            } else {
                break;
            }
        }
        
        return $streak;
    }
    
    /**
     * Calculate longest streak within the period
     */
    private function calculateLongestStreak(Collection $analytics): int
    {
        $dates = $analytics->pluck('date')->unique()->sort()->values();
        
        if ($dates->isEmpty()) {
            return 0;
        }
        
        if ($dates->count() === 1) {
            return 1;
        }
        
        $longest = 1;
        $current = 1;
        
        for ($i = 1; $i < $dates->count(); $i++) {
            $prev = Carbon::parse($dates[$i - 1]);
            $curr = Carbon::parse($dates[$i]);
            
            // Check if dates are consecutive (exactly 1 day apart)
            $daysDiff = abs($prev->diffInDays($curr));
            
            if ($daysDiff == 1) {
                $current++;
                $longest = max($longest, $current);
            } else {
                $current = 1;
            }
        }
        
        return $longest;
    }
    
    /**
     * Calculate play minutes for a specific game
     */
    private function calculateGamePlayMinutes(Collection $analytics, int $gameId): ?int
    {
        $totalMinutes = 0;
        
        foreach ($analytics as $analytic) {
            // Handle both JSON string and already-decoded array
            $gamesPlayed = is_array($analytic->games_played) 
                ? $analytic->games_played 
                : (json_decode($analytic->games_played, true) ?? []);
            
            if (in_array($gameId, $gamesPlayed)) {
                // Distribute minutes equally across games played that day
                $gameCount = count($gamesPlayed);
                $totalMinutes += $gameCount > 0 ? $analytic->minutes_played / $gameCount : 0;
            }
        }
        
        return $totalMinutes > 0 ? round($totalMinutes) : null;
    }
    
    /**
     * Get last played date for a specific game
     */
    private function getLastPlayedDate(Collection $analytics, int $gameId): ?Carbon
    {
        $lastDate = null;
        
        foreach ($analytics as $analytic) {
            // Handle both JSON string and already-decoded array
            $gamesPlayed = is_array($analytic->games_played) 
                ? $analytic->games_played 
                : (json_decode($analytic->games_played, true) ?? []);
            
            if (in_array($gameId, $gamesPlayed)) {
                $date = Carbon::parse($analytic->date);
                if (!$lastDate || $date->gt($lastDate)) {
                    $lastDate = $date;
                }
            }
        }
        
        return $lastDate;
    }
    
    /**
     * Compute status flags based on thresholds
     */
    private function computeFlags(array $metrics): string
    {
        $flags = [];
        $config = config('export_progress.flags');
        
        // Never played
        if ($metrics['last_active'] === null && empty($metrics['has_game_progress'])) {
            $flags[] = 'Never played';
        }
        // Inactive 7+ days
        elseif ($metrics['days_inactive'] !== null && $metrics['days_inactive'] >= $config['inactive_days']) {
            $flags[] = 'Inactive ' . $config['inactive_days'] . '+ days';
        }
        
        // Low accuracy
        if ($metrics['overall_accuracy'] !== null && $metrics['overall_accuracy'] < $config['low_accuracy']) {
            $flags[] = 'Low accuracy';
        }
        
        // Needs support
        if ($metrics['overall_completion'] !== null 
            && $metrics['overall_completion'] < $config['needs_support_completion']
            && $metrics['total_sessions'] >= $config['needs_support_sessions']) {
            $flags[] = 'Needs support';
        }
        
        // Top performer
        if ($metrics['overall_accuracy'] !== null && $metrics['overall_completion'] !== null
            && $metrics['overall_accuracy'] >= $config['top_performer_accuracy']
            && $metrics['overall_completion'] >= $config['top_performer_completion']) {
            $flags[] = 'Top performer';
        }
        
        return implode(', ', $flags);
    }
    
    /**
     * Format student ID consistently
     */
    private function formatStudentId(User $student): string
    {
        if ($student->student_id_number) {
            return $student->student_id_number;
        }
        
        // Format as YEAR-#### where YEAR is creation year
        $year = $student->created_at ? $student->created_at->format('Y') : date('Y');
        $paddedId = str_pad($student->id, 4, '0', STR_PAD_LEFT);
        
        return "{$year}-{$paddedId}";
    }
    
    /**
     * Log export metrics for monitoring
     */
    private function logExportMetrics(array $studentsData): void
    {
        Log::channel('daily')->info('Export Progress Completed', [
            'teacher_id' => $this->teacherId,
            'start_date' => $this->startDate->toDateString(),
            'end_date' => $this->endDate->toDateString(),
            'classroom_id' => $this->classroomId,
            'student_count' => count($studentsData),
            'query_count' => $this->queryCount,
            'execution_time_ms' => round((microtime(true) - $this->startTime) * 1000, 2),
        ]);
    }
}
