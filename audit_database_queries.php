<?php
/**
 * Analytics Audit - Database Query Script
 * 
 * This script runs READ-ONLY SELECT queries for the analytics audit.
 * NO personal data is output - only aggregates and counts.
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== ANALYTICS AUDIT - DATABASE QUERIES ===\n";
echo "Date: " . date('Y-m-d H:i:s') . "\n";
echo "READ-ONLY - Aggregate counts only\n\n";

// SECTION 2: Schema and Row Counts
echo "--- SECTION 2: DATABASE SCHEMA ---\n\n";

$tables = [
    'users',
    'classrooms',
    'classroom_student',
    'games',
    'student_game_progress',
    'student_analytics',
    'student_badges',
    'student_daily_activity',
];

foreach ($tables as $table) {
    echo "Table: {$table}\n";
    
    // Row count
    $count = DB::table($table)->count();
    echo "  Total rows: {$count}\n";
    
    // Date range if applicable
    if (in_array($table, ['student_analytics', 'student_daily_activity'])) {
        $dateColumn = $table === 'student_analytics' ? 'date' : 'activity_date';
        $minMax = DB::table($table)
            ->selectRaw("MIN({$dateColumn}) as min_date, MAX({$dateColumn}) as max_date")
            ->first();
        echo "  Date range: {$minMax->min_date} to {$minMax->max_date}\n";
    }
    
    if ($table === 'student_badges') {
        $minMax = DB::table($table)
            ->selectRaw("MIN(earned_at) as min_date, MAX(earned_at) as max_date")
            ->first();
        echo "  Earned range: {$minMax->min_date} to {$minMax->max_date}\n";
    }
    
    echo "\n";
}

// User role breakdown
echo "Users by role:\n";
$roleBreakdown = DB::table('users')->select('role', DB::raw('COUNT(*) as count'))
    ->groupBy('role')
    ->get();
foreach ($roleBreakdown as $row) {
    echo "  {$row->role}: {$row->count}\n";
}
echo "\n";

// SECTION 7: Data Quality Checks
echo "--- SECTION 7: DATA QUALITY CHECKS ---\n\n";

// 1. Duplicate (student_id, game_id) in student_game_progress
echo "1. Duplicate (student_id, game_id) in student_game_progress:\n";
$duplicates = DB::select("
    SELECT student_id, game_id, COUNT(*) as count 
    FROM student_game_progress 
    GROUP BY student_id, game_id 
    HAVING COUNT(*) > 1
");
echo "   Found " . count($duplicates) . " duplicate combinations\n";
$affectedStudents = collect($duplicates)->pluck('student_id')->unique()->count();
echo "   Affecting {$affectedStudents} students\n";
if (count($duplicates) <= 10) {
    foreach ($duplicates as $dup) {
        echo "   - Student ID {$dup->student_id}, Game ID {$dup->game_id}: {$dup->count} records\n";
    }
}
echo "\n";

// 2. Duplicate (student_id, date) in student_analytics
echo "2. Duplicate (student_id, date) in student_analytics:\n";
$analyticDuplicates = DB::select("
    SELECT COUNT(*) as count
    FROM (
        SELECT student_id, date, COUNT(*) as cnt 
        FROM student_analytics 
        GROUP BY student_id, date 
        HAVING COUNT(*) > 1
    ) sub
");
echo "   Found " . ($analyticDuplicates[0]->count ?? 0) . " duplicate combinations\n\n";

// 3. Duplicate badges
echo "3. Duplicate (student_id, badge_name) in student_badges:\n";
$badgeDuplicates = DB::select("
    SELECT COUNT(*) as count
    FROM (
        SELECT student_id, badge_name, COUNT(*) as cnt 
        FROM student_badges 
        GROUP BY student_id, badge_name 
        HAVING COUNT(*) > 1
    ) sub
");
echo "   Found " . ($badgeDuplicates[0]->count ?? 0) . " duplicate combinations\n\n";

// 4. high_score inconsistencies
echo "4. Records where high_score calculation might be wrong:\n";
echo "   (This requires complex JSON parsing - checking in code instead)\n\n";

// 5. level_scores count vs current_level
echo "5. Distribution of level_scores array size vs current_level:\n";
$sampleProgress = DB::table('student_game_progress')
    ->select('current_level', 'level_scores')
    ->limit(100)
    ->get();
$equal = 0;
$oneLess = 0;
$other = 0;
foreach ($sampleProgress as $p) {
    $scores = json_decode($p->level_scores, true) ?? [];
    $scoreCount = count($scores);
    if ($scoreCount === $p->current_level) {
        $equal++;
    } elseif ($scoreCount === $p->current_level - 1) {
        $oneLess++;
    } else {
        $other++;
    }
}
echo "   Sample of 100 records:\n";
echo "   - Array size = current_level: {$equal}\n";
echo "   - Array size = current_level - 1: {$oneLess}\n";
echo "   - Other: {$other}\n\n";

// 6. current_level > total_levels
echo "6. Records where current_level > game.total_levels:\n";
$overLimit = DB::select("
    SELECT COUNT(*) as count
    FROM student_game_progress sgp
    JOIN games g ON sgp.game_id = g.id
    WHERE sgp.current_level > g.total_levels
");
echo "   Found " . ($overLimit[0]->count ?? 0) . " records\n\n";

// Null or empty level_scores
$nullScores = DB::select("
    SELECT COUNT(*) as count
    FROM student_game_progress
    WHERE level_scores IS NULL OR level_scores::text = '[]'
");
echo "   Records with null/empty level_scores: " . ($nullScores[0]->count ?? 0) . "\n\n";

// 7. Score ranges
echo "7. Score range analysis:\n";
// This requires parsing JSON, checking samples
$invalidScores = 0;
$highAvgScores = 0;
$sampleForScores = DB::table('student_game_progress')
    ->select('level_scores')
    ->whereNotNull('level_scores')
    ->limit(500)
    ->get();
foreach ($sampleForScores as $p) {
    $scores = json_decode($p->level_scores, true) ?? [];
    foreach ($scores as $score) {
        if ($score < 0 || $score > 100) {
            $invalidScores++;
        }
    }
    if (!empty($scores)) {
        $avg = array_sum($scores) / count($scores);
        if ($avg > 100) {
            $highAvgScores++;
        }
    }
}
echo "   Sample of 500 progress records:\n";
echo "   - Individual scores < 0 or > 100: {$invalidScores}\n";
echo "   - Records with avg_score > 100: {$highAvgScores}\n\n";

// 8. student_analytics plausibility
echo "8. Student analytics plausibility checks:\n";
$maxMinutes = DB::table('student_analytics')->max('minutes_played');
$percentile99 = DB::table('student_analytics')
    ->orderBy('minutes_played', 'desc')
    ->offset((int)(DB::table('student_analytics')->count() * 0.01))
    ->limit(1)
    ->value('minutes_played');
echo "   Max minutes_played: {$maxMinutes}\n";
echo "   99th percentile: {$percentile99}\n";

$negativeMinutes = DB::table('student_analytics')->where('minutes_played', '<', 0)->count();
echo "   Negative minutes_played: {$negativeMinutes}\n";

$highLevels = DB::table('student_analytics')->where('levels_completed', '>', 100)->count();
echo "   Daily levels_completed > 100: {$highLevels}\n";

$streakBugs = DB::table('student_analytics')
    ->whereColumn('longest_streak', '<', 'current_streak')
    ->count();
echo "   Records where longest_streak < current_streak: {$streakBugs}\n\n";

// 9. Streak duration vs account age
echo "9. Streaks exceeding possible duration:\n";
$impossibleStreaks = DB::select("
    SELECT COUNT(*) as count
    FROM student_analytics sa
    JOIN users u ON sa.student_id = u.id
    WHERE sa.longest_streak > EXTRACT(DAY FROM (NOW() - u.created_at))
");
echo "   Streaks longer than account age: " . ($impossibleStreaks[0]->count ?? 0) . "\n\n";

// 10. Invalid game IDs in games_played
echo "10. Invalid game IDs in student_analytics.games_played:\n";
$validGameIds = DB::table('games')->pluck('id')->toArray();
$invalidGameIds = 0;
$sampleAnalytics = DB::table('student_analytics')
    ->select('games_played')
    ->whereNotNull('games_played')
    ->limit(500)
    ->get();
foreach ($sampleAnalytics as $a) {
    $games = json_decode($a->games_played, true) ?? [];
    foreach ($games as $gameId) {
        if (!in_array($gameId, $validGameIds)) {
            $invalidGameIds++;
        }
    }
}
echo "   Sample of 500 analytics: {$invalidGameIds} invalid game IDs found\n\n";

// 11. Progress without analytics, analytics without progress
echo "11. Data consistency between tables:\n";
$progressWithoutAnalytics = DB::select("
    SELECT COUNT(DISTINCT sgp.student_id) as count
    FROM student_game_progress sgp
    LEFT JOIN student_analytics sa ON sgp.student_id = sa.student_id
    WHERE sa.id IS NULL
");
echo "   Students with progress but no analytics: " . ($progressWithoutAnalytics[0]->count ?? 0) . "\n";

$analyticsWithoutProgress = DB::select("
    SELECT COUNT(DISTINCT sa.student_id) as count
    FROM student_analytics sa
    LEFT JOIN student_game_progress sgp ON sa.student_id = sgp.student_id
    WHERE sgp.id IS NULL
");
echo "   Students with analytics but no progress: " . ($analyticsWithoutProgress[0]->count ?? 0) . "\n\n";

// 12. Student enrollment issues
echo "12. Student enrollment checks:\n";
$multiClassroom = DB::select("
    SELECT COUNT(DISTINCT student_id) as count
    FROM (
        SELECT student_id, COUNT(DISTINCT classroom_id) as classroom_count
        FROM classroom_student
        GROUP BY student_id
        HAVING COUNT(DISTINCT classroom_id) > 1
    ) sub
");
echo "   Students in multiple classrooms: " . ($multiClassroom[0]->count ?? 0) . "\n";

$createdNoClassroom = DB::select("
    SELECT COUNT(*) as count
    FROM users u
    WHERE u.role = 'student'
        AND u.created_by_teacher_id IS NOT NULL
        AND u.id NOT IN (SELECT student_id FROM classroom_student)
");
echo "   Students created by teacher but not in classroom: " . ($createdNoClassroom[0]->count ?? 0) . "\n";

$inactiveWithActivity = DB::select("
    SELECT COUNT(DISTINCT sa.student_id) as count
    FROM student_analytics sa
    JOIN users u ON sa.student_id = u.id
    WHERE u.is_active = false
        AND sa.date >= CURRENT_DATE - INTERVAL '30 days'
");
echo "   Inactive students with activity in last 30 days: " . ($inactiveWithActivity[0]->count ?? 0) . "\n\n";

// 13. Summary counts
echo "13. Summary statistics:\n";
$distinctStudents = DB::table('users')->where('role', 'student')->count();
echo "   Total students: {$distinctStudents}\n";

$distinctTeachers = DB::table('users')->where('role', 'teacher')->count();
echo "   Total teachers: {$distinctTeachers}\n";

$distinctClassrooms = DB::table('classrooms')->count();
echo "   Total classrooms: {$distinctClassrooms}\n";

$progressByGame = DB::table('student_game_progress')
    ->join('games', 'student_game_progress.game_id', '=', 'games.id')
    ->select('games.name', DB::raw('COUNT(*) as count'))
    ->groupBy('games.name')
    ->get();
echo "   Progress records by game:\n";
foreach ($progressByGame as $row) {
    echo "   - {$row->name}: {$row->count}\n";
}
echo "\n";

// JSON column samples
echo "--- JSON COLUMN SAMPLES (Anonymized) ---\n\n";

echo "student_game_progress.level_scores (3 samples):\n";
$levelScoresSamples = DB::select("
    SELECT level_scores
    FROM student_game_progress
    WHERE level_scores IS NOT NULL
        AND level_scores::text != '[]'
    LIMIT 3
");
foreach ($levelScoresSamples as $i => $sample) {
    echo "  Sample " . ($i + 1) . ": " . json_encode($sample->level_scores) . "\n";
}
echo "\n";

echo "student_analytics.games_played (3 samples):\n";
$gamesPlayedSamples = DB::select("
    SELECT games_played
    FROM student_analytics
    WHERE games_played IS NOT NULL
        AND games_played::text != '[]'
    LIMIT 3
");
foreach ($gamesPlayedSamples as $i => $sample) {
    echo "  Sample " . ($i + 1) . ": " . json_encode($sample->games_played) . "\n";
}
echo "\n";

// Get actual constraints from database
echo "--- ACTUAL DATABASE CONSTRAINTS ---\n\n";

echo "student_game_progress constraints:\n";
$sgpConstraints = DB::select("
    SELECT conname, contype, pg_get_constraintdef(oid) as definition
    FROM pg_constraint
    WHERE conrelid = 'student_game_progress'::regclass
");
foreach ($sgpConstraints as $con) {
    $type = match($con->contype) {
        'p' => 'PRIMARY KEY',
        'f' => 'FOREIGN KEY',
        'u' => 'UNIQUE',
        'c' => 'CHECK',
        default => $con->contype
    };
    echo "  {$con->conname} ({$type}): {$con->definition}\n";
}
echo "\n";

echo "student_analytics constraints:\n";
$saConstraints = DB::select("
    SELECT conname, contype, pg_get_constraintdef(oid) as definition
    FROM pg_constraint
    WHERE conrelid = 'student_analytics'::regclass
");
foreach ($saConstraints as $con) {
    $type = match($con->contype) {
        'p' => 'PRIMARY KEY',
        'f' => 'FOREIGN KEY',
        'u' => 'UNIQUE',
        'c' => 'CHECK',
        default => $con->contype
    };
    echo "  {$con->conname} ({$type}): {$con->definition}\n";
}
echo "\n";

// Indexes
echo "--- INDEXES ---\n\n";

echo "student_game_progress indexes:\n";
$sgpIndexes = DB::select("
    SELECT indexname, indexdef
    FROM pg_indexes
    WHERE tablename = 'student_game_progress'
");
foreach ($sgpIndexes as $idx) {
    echo "  {$idx->indexname}:\n    {$idx->indexdef}\n";
}
echo "\n";

echo "student_analytics indexes:\n";
$saIndexes = DB::select("
    SELECT indexname, indexdef
    FROM pg_indexes
    WHERE tablename = 'student_analytics'
");
foreach ($saIndexes as $idx) {
    echo "  {$idx->indexname}:\n    {$idx->indexdef}\n";
}
echo "\n";

echo "=== AUDIT QUERIES COMPLETE ===\n";
