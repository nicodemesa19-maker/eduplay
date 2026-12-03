# Section 5: Export

**Date:** December 3, 2026  
**Implementation:** NEW (Phase 2 Rebuild, completed ~November 2026)  
**Status:** Replaces old CSV export that had performance issues

---

## Overview

The export feature generates a 5-sheet Excel workbook containing student progress data for a teacher's classroom(s) over a specified date range.

**Entry Point:** `GET /teacher/export-progress`  
**Controller Method:** `TeacherController@exportProgress` (lines 234-299)  
**Service:** `ExportProgressService` (695 lines)  
**Export Wrapper:** `StudentProgressExport` (Maatwebsite/Excel)  
**Sheet Classes:** 5 classes in `app/Exports/Sheets/`

---

## Controller: TeacherController@exportProgress

**File:** `app/Http/Controllers/Auth/TeacherController.php`  
**Lines:** 234-299

```php
public function exportProgress(Request $request)
{
    try {
        // Validate inputs
        $validated = $request->validate([
            'start_date' => 'nullable|date|before_or_equal:end_date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'classroom_id' => 'nullable|integer|exists:classrooms,id',
        ]);
        
        // Set defaults
        $defaultDays = config('export_progress.default_days', 7);
        $endDate = $validated['end_date'] ?? now();
        $startDate = $validated['start_date'] ?? now()->subDays($defaultDays - 1);
        $classroomId = $validated['classroom_id'] ?? null;
        
        // Convert to Carbon if strings
        $startDate = $startDate instanceof \Carbon\Carbon ? $startDate : \Carbon\Carbon::parse($startDate);
        $endDate = $endDate instanceof \Carbon\Carbon ? $endDate : \Carbon\Carbon::parse($endDate);
        
        // Authorize: If classroom_id specified, verify teacher owns it
        if ($classroomId) {
            $classroom = Classroom::findOrFail($classroomId);
            if ($classroom->teacher_id !== auth()->id()) {
                abort(403, 'You do not have access to this classroom.');
            }
        }
        
        // Call service to get data
        $service = new \App\Services\ExportProgressService();
        $data = $service->getData(
            auth()->id(),
            $startDate,
            $endDate,
            $classroomId
        );
        
        // Generate filename
        $filename = 'student_progress_' . now()->format('Y-m-d_H-i') . '.xlsx';
        
        // Return Excel download
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\StudentProgressExport($data),
            $filename
        );
        
    } catch (\Illuminate\Validation\ValidationException $e) {
        // Return validation errors
        return back()->withErrors($e->errors())->withInput();
        
    } catch (\Illuminate\Database\QueryException $e) {
        // Log and return user-friendly error
        \Log::error('Export query error', [
            'teacher_id' => auth()->id(),
            'error' => $e->getMessage()
        ]);
        
        return response()->json([
            'error' => 'Export timeout. Please narrow the date range or contact support.',
            'message' => 'The export took too long to complete. Try reducing the date range or filtering to a specific classroom.'
        ], 500);
        
    } catch (\Exception $e) {
        // Log and return generic error
        \Log::error('Export failed', [
            'teacher_id' => auth()->id(),
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'error' => 'Export failed',
            'message' => 'An unexpected error occurred. Please try again or contact support.'
        ], 500);
    }
}
```

### Date Range Logic

**Default:**  
- `end_date` = now()
- `start_date` = now() - (default_days - 1)
- `default_days` = 7 (from config/export_progress.php)
- **Result:** Last 7 days of data

**User-Specified:**  
- Teacher can override with query parameters: `?start_date=2026-11-01&end_date=2026-11-30`
- Validation ensures start_date ≤ end_date

**Per-Student Application:**  
- Date range is NOT per-student
- ALL students get the SAME date range (the one specified in request)
- Analytics filtered to: `WHERE date BETWEEN start_date AND end_date`

---

## Service: ExportProgressService::getData()

**File:** `app/Services/ExportProgressService.php`  
**Lines:** 1-695

### Main Entry Point

**Method:** `getData(int $teacherId, Carbon $startDate, Carbon $endDate, ?int $classroomId)`  
**Returns:** Array with 5 keys: `info`, `students`, `game_progress`, `badges`, `class_summary`

### Query Strategy (6 Fixed Queries)

**Query 1:** `fetchStudentIds()` - Lines 71-85  
- Get student IDs in teacher's classrooms
- Uses JOIN on classroom_student + classrooms
- Filter by classroom_id if specified
- Returns Collection of IDs

**Query 2:** `fetchStudents()` - Lines 90-99  
- Get full User models with classrooms relationship
- Uses `whereIn('id', $studentIds)` + eager load
- Returns keyed by student ID

**Query 3:** `fetchGameProgress()` - Lines 104-119  
**CRITICAL - Deduplication Query:**
```php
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
```

**How Deduplication Works:**  
1. For each progress record (sgp1), check if there exists another record (sgp2)
2. With same student_id and game_id
3. But with a LATER updated_at timestamp
4. If such a record exists, exclude sgp1 (keep only the latest)
5. **Result:** One row per (student_id, game_id) - the most recently updated

**Query 4:** `fetchAnalytics()` - Lines 124-131  
- Get StudentAnalytic records
- Filter: `WHERE student_id IN (...) AND date BETWEEN start_date AND end_date`
- Groups by student_id for aggregation

**Query 5:** `fetchBadges()` - Lines 136-141  
- Get StudentBadge records
- Filter: `WHERE student_id IN (...) AND earned_at BETWEEN start_date AND end_date`

**Query 6:** `fetchGames()` - Lines 146-156  
- Get Game metadata for games that appear in progress data
- Uses `whereIn('id', uniqueGameIds)`

### Aggregation Methods

#### aggregateStudentMetrics() - Lines 161-262

**Purpose:** Calculate per-student summary metrics

**Inputs:**
- Collection of students
- Analytics grouped by student_id
- Game progress grouped by student_id
- Badges grouped by student_id

**Calculations:**

1. **total_minutes** = SUM(analytics.minutes_played)  
   Line 177: `$totalMinutes = $studentAnalytics->sum('minutes_played');`

2. **total_sessions** = COUNT(analytics rows)  
   Line 178: `$totalSessions = $studentAnalytics->count();`

3. **last_active** = MAX(analytics.date)  
   Line 179: `$lastActive = $studentAnalytics->max('date');`

4. **avg_session_minutes** = total_minutes / total_sessions (or null if 0 sessions)  
   Line 180: `$avgSessionMinutes = $totalSessions > 0 ? round($totalMinutes / $totalSessions, 1) : null;`

5. **days_inactive** = now().diffInDays(last_active), floored to non-negative integer  
   Lines 183-187:
   ```php
   $daysInactive = null;
   if ($lastActive) {
       $daysInactive = now()->diffInDays(Carbon::parse($lastActive), false);
       $daysInactive = max(0, floor($daysInactive));
   }
   ```
   **Note:** This calculates days since last_active to NOW, NOT to end_date  
   **Impact:** If export is run days after end_date, days_inactive will be inflated

6. **current_streak** = calculateCurrentStreak(analytics, end_date)  
   See dedicated section below

7. **longest_streak** = calculateLongestStreak(analytics)  
   See dedicated section below

8. **overall_completion** = average of (levels_completed) across all games  
   Lines 195-220:
   ```php
   $completions = [];
   foreach ($studentProgress as $progress) {
       $levelScores = is_array($progress->level_scores) 
           ? $progress->level_scores 
           : (json_decode($progress->level_scores, true) ?? []);
       $levelsCompleted = count($levelScores);
       
       if ($progress->current_level > 0) {
           $completions[] = $levelsCompleted;
       }
   }
   
   $overallCompletion = !empty($completions) ? round(array_sum($completions) / count($completions), 1) : 0;
   ```
   **Formula:** AVG(count(level_scores) for each game)  
   **NOT:** completion percentage relative to total_levels

9. **overall_accuracy** = average of avg_score across all games  
   Lines 212-220:
   ```php
   $accuracies = [];
   foreach ($studentProgress as $progress) {
       $levelScores = /* decoded */;
       if (!empty($levelScores)) {
           $avgScore = array_sum($levelScores) / count($levelScores);
           $accuracies[] = $avgScore;
       }
   }
   
   $overallAccuracy = !empty($accuracies) ? round(array_sum($accuracies) / count($accuracies), 1) : 0;
   ```

10. **badges_earned** = COUNT(badges for student)  
    Line 254: `'badges_earned' => $studentBadges->count()`

11. **status_flags** = computeFlags(metrics)  
    See dedicated section below

**Output:** Array of student summary records

#### aggregateGameProgress() - Lines 267-359

**Purpose:** Calculate per-(student,game) metrics

**Key Calculations:**

1. **levels_completed** = count(level_scores)  
   Line 283: `$levelsCompleted = count($levelScores);`

2. **total_levels** = game.total_levels ?? 10  
   Line 284: `$totalLevels = $game->total_levels ?? 10;`

3. **best_score** = MAX(level_scores)  
   Line 286: `$bestScore = !empty($levelScores) ? max($levelScores) : 0;`

4. **avg_score** = AVG(level_scores)  
   Line 287: `$avgScore = !empty($levelScores) ? round(array_sum($levelScores) / count($levelScores), 1) : 0;`

5. **completion_percent** = (levels_completed / total_levels) * 100  
   Line 288: `$completionPercent = $totalLevels > 0 ? round(($levelsCompleted / $totalLevels) * 100, 1) : 0;`

6. **accuracy_percent** = avg_score (assumes scores are 0-100)  
   Line 289: `$accuracyPercent = $avgScore;`

7. **play_minutes_game** = calculateGamePlayMinutes(analytics, game_id)  
   See dedicated section below

8. **last_played** = getLastPlayedDate(analytics, game_id)  
   See dedicated section below

9. **class_avg_score** = from calculateClassAverages()  
   Line 297: `$classAvgScore = $classAverages[$game->id] ?? 0;`

10. **diff_vs_class** = avg_score - class_avg_score  
    Line 298: `$diffVsClass = $avgScore - $classAvgScore;`

**Output:** Array of game progress records

---

## Streak Calculations

### calculateCurrentStreak() - Lines 575-595

**Purpose:** Calculate consecutive days ending on period end date

**Algorithm:**
```php
private function calculateCurrentStreak(Collection $analytics, Carbon $endDate): int
{
    $dates = $analytics->pluck('date')->sort()->values();
    
    // If no data or last date is not the end date, streak is 0
    if ($dates->isEmpty() || $dates->last() !== $endDate->toDateString()) {
        return 0;
    }
    
    $streak = 0;
    $currentDate = $endDate->copy();
    
    // Count backwards from end date
    foreach ($dates->reverse() as $date) {
        if ($date === $currentDate->toDateString()) {
            $streak++;
            $currentDate->subDay();
        } else {
            break; // Gap found
        }
    }
    
    return $streak;
}
```

**Example:**
- end_date = 2026-12-02
- analytics dates = [2026-11-28, 2026-11-30, 2026-12-01, 2026-12-02]
- Result: streak = 2 (only Dec 1 and Dec 2 are consecutive from end)

**Key Behavior:**
- Streak MUST end on period end date
- If student didn't play on end date, streak = 0
- Gaps break the streak

### calculateLongestStreak() - Lines 600-625

**Purpose:** Find maximum consecutive days within the period

**Algorithm:**
```php
private function calculateLongestStreak(Collection $analytics): int
{
    $dates = $analytics->pluck('date')->sort()->values();
    
    if ($dates->isEmpty()) {
        return 0;
    }
    
    $longest = 1;
    $current = 1;
    
    for ($i = 1; $i < $dates->count(); $i++) {
        $prev = Carbon::parse($dates[$i - 1]);
        $curr = Carbon::parse($dates[$i]);
        
        if ($curr->diffInDays($prev) === 1) {
            $current++;
            $longest = max($longest, $current);
        } else {
            $current = 1; // Reset
        }
    }
    
    return $longest;
}
```

**Example:**
- dates = [2026-11-28, 2026-11-29, 2026-11-30, 2026-12-02]
- Streaks: 3 days (28-30), then 1 day (Dec 2)
- Result: longest = 3

---

## Play Minutes Per Game

### calculateGamePlayMinutes() - Lines 630-653

**Purpose:** Estimate play time for a specific game

**Algorithm:**
```php
private function calculateGamePlayMinutes(Collection $analytics, int $gameId): ?int
{
    $totalMinutes = 0;
    
    foreach ($analytics as $analytic) {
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
```

**Example:**
- Day 1: played games [1, 2, 3], total 30 minutes → game 1 gets 10 minutes
- Day 2: played games [1], total 15 minutes → game 1 gets 15 minutes
- Result: game 1 total = 25 minutes

**❌ DATA QUALITY ISSUE:**  
Current database has game NAMES in games_played, not game IDs:
```json
["math_card_match", "number_wars"] // Should be [1, 2]
```
Result: `in_array($gameId, $gamesPlayed)` will NEVER match  
**Impact:** play_minutes_game will be NULL for all records

---

## Status Flags

### computeFlags() - Lines 686-717

**Purpose:** Generate status flag string based on thresholds

**Thresholds (from config/export_progress.php):**
```php
'flags' => [
    'inactive_days' => 7,
    'low_accuracy' => 50,
    'needs_support_completion' => 30,
    'needs_support_sessions' => 3,
    'top_performer_accuracy' => 85,
    'top_performer_completion' => 80,
]
```

**Logic:**
```php
private function computeFlags(array $metrics): string
{
    $flags = [];
    $config = config('export_progress.flags');
    
    // Never played
    if ($metrics['last_active'] === null) {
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
```

**Possible Flags:**
1. "Never played" - no last_active date
2. "Inactive 7+ days" - days_inactive ≥ 7
3. "Low accuracy" - overall_accuracy < 50
4. "Needs support" - overall_completion < 30 AND total_sessions ≥ 3
5. "Top performer" - overall_accuracy ≥ 85 AND overall_completion ≥ 80

**Multiple flags:** Joined with ", " (e.g., "Low accuracy, Needs support")

---

## Export Sheets

### Sheet 1: Info

**File:** `app/Exports/Sheets/InfoSheet.php`  
**Purpose:** Export metadata

**Columns:**
1. Export Date
2. Export Time
3. Period Start Date
4. Period End Date
5. Days in Period
6. Classroom Filter
7. Number of Students
8. Number of Games
9. Rows in Students Sheet
10. Rows in Game Progress Sheet
11. Rows in Badges Sheet
12. Rows in Class Summary Sheet
13. Export Complete (Yes/No)
14. Generated By (teacher name)
15. Query Count (for performance monitoring)
16. Execution Time (ms)

**Data Source:** `ExportProgressService::buildInfoData()` lines 450-478

### Sheet 2: Students

**File:** `app/Exports/Sheets/StudentsSheet.php`  
**Purpose:** One row per student

**Columns:**
1. Student ID - `formatStudentId(student)` - student_id_number or YEAR-####
2. Student Name - `student.name`
3. Grade Level - `student.grade_level`
4. Classroom - `student.classrooms.first().name`
5. Teacher - `auth().user().name`
6. Last Active Date - MAX(analytics.date) in period
7. Days Inactive - `now().diffInDays(last_active)`
8. Total Sessions - COUNT(analytics rows)
9. Total Play Minutes - SUM(analytics.minutes_played)
10. Avg Session Minutes - total_minutes / total_sessions
11. Current Streak - Consecutive days ending on end_date
12. Longest Streak - Max consecutive days in period
13. Overall Completion % - AVG(levels_completed) across games
14. Overall Accuracy % - AVG(avg_score) across games
15. Badges Earned - COUNT(badges in period)
16. Status Flags - Computed from thresholds

**Row Count:** One per student (even if no activity)

### Sheet 3: Game Progress

**File:** `app/Exports/Sheets/GameProgressSheet.php`  
**Purpose:** One row per (student, game) combination

**Columns:**
1. Student ID - same as Students sheet
2. Game Key - game.name (e.g., "math_card_match")
3. Game Display Name - game.display_name ?? game.name
4. Levels Completed - COUNT(level_scores)
5. Levels Available - game.total_levels
6. Completion % - (levels_completed / levels_available) * 100
7. Highest Level Reached - progress.current_level
8. Best Score - MAX(level_scores)
9. Avg Score - AVG(level_scores)
10. Accuracy % - same as Avg Score (assumes 0-100 scale)
11. Attempts - same as Levels Completed
12. Play Minutes (Game) - Estimated from analytics (currently broken)
13. Last Played - Most recent date this game appears in analytics.games_played
14. Class Avg Score - Average of avg_score across all students for this game
15. Difference vs Class - student avg_score - class_avg_score

**Row Count:** One per unique (student_id, game_id) in progress data  
**Note:** Students with no progress for a game are NOT included

### Sheet 4: Badges

**File:** `app/Exports/Sheets/BadgesSheet.php`  
**Purpose:** One row per badge earned in period

**Columns:**
1. Student ID - same as Students sheet
2. Badge Name - badge.badge_name (e.g., "Fire Starter 🔥")
3. Badge Type - badge.badge_type (streak/score/achievement)
4. Badge Level - badge.badge_level (1-3 for tiered badges)
5. Value - badge.value (e.g., 7 for 7-day streak)
6. Date Earned - badge.earned_at

**Row Count:** One per badge earned between start_date and end_date

### Sheet 5: Class Summary

**File:** `app/Exports/Sheets/ClassSummarySheet.php`  
**Purpose:** Aggregated per-game statistics

**Columns:**
1. Classroom - classroom.name or "All Classrooms"
2. Game Display Name - game.display_name
3. Active Students - COUNT(DISTINCT student_id) for this game
4. Avg Completion % - AVG(completion_percent) across students
5. Avg Score - AVG(avg_score) across students
6. Avg Accuracy % - AVG(accuracy_percent) across students

**Row Count:** One per game that has progress data

---

## Response Building

### In-Memory Construction

**Method:** `StudentProgressExport::sheets()` returns array of sheet objects  
**Memory:** All data loaded into PHP memory before Excel generation

**Approximate Memory per Student:**
- Student row: ~200 bytes
- Game progress rows (8 games): ~1.6 KB
- Badges (avg 4): ~400 bytes
- **Total per student:** ~2.2 KB

**For 100 students:** ~220 KB of raw data (before Excel overhead)

### Excel Generation

**Library:** Maatwebsite/Excel v3.1.70 (wrapper for PhpSpreadsheet)  
**Method:** `Excel::download($export, $filename)`

**Process:**
1. Calls `$export->sheets()` to get sheet array
2. For each sheet:
   - Calls `array()` to get data
   - Calls `map($row)` for each row
   - Calls `headings()` for header row
   - Applies `columnFormats()` and `styles()`
3. Writes to temporary file
4. Streams file to browser
5. Deletes temporary file

**Streaming:** File is built in memory then streamed as a single response  
**NOT incremental:** Cannot add rows after headers sent

### Exception Handling

**Location:** `TeacherController@exportProgress` lines 268-299

**Exception Types:**

1. **ValidationException** - Invalid date range or classroom_id
   - Response: Redirect back with validation errors
   - HTTP: 302 redirect

2. **QueryException** - Database timeout or error
   - Log: 'Export query error' with teacher_id and error message
   - Response: JSON with user-friendly message
   - HTTP: 500
   - Message: "Export timeout. Please narrow the date range or contact support."

3. **Generic Exception** - Any other error
   - Log: 'Export failed' with full stack trace
   - Response: JSON error
   - HTTP: 500
   - Message: "An unexpected error occurred. Please try again or contact support."

**Mid-Export Failure:**
- If exception occurs AFTER headers sent (during Excel generation), response will be incomplete
- Browser may receive partial .xlsx file (corrupted)
- Laravel cannot catch exceptions after output has started
- **Mitigation:** Service builds all data BEFORE calling Excel::download()

---

## Column Mapping Summary Table

| Export Column | Source Table | Source Column(s) | Calculation | File:Line |
|--------------|--------------|------------------|-------------|-----------|
| **STUDENTS SHEET** |
| Student ID | users | student_id_number OR id | `student_id_number ?? "{year}-{id}"` | ExportProgressService:719 |
| Student Name | users | name | Direct | - |
| Grade Level | users | grade_level | Direct | - |
| Classroom | classrooms | name | First classroom only | - |
| Teacher | users (auth) | name | Current teacher | - |
| Last Active Date | student_analytics | date | MAX(date) in period | ExportProgressService:179 |
| Days Inactive | - | - | `now().diffInDays(last_active)` | ExportProgressService:183-187 |
| Total Sessions | student_analytics | id | COUNT(*) in period | ExportProgressService:178 |
| Total Play Minutes | student_analytics | minutes_played | SUM(minutes_played) | ExportProgressService:177 |
| Avg Session Minutes | - | - | total_minutes / total_sessions | ExportProgressService:180 |
| Current Streak | student_analytics | date | Consecutive days ending on end_date | ExportProgressService:575-595 |
| Longest Streak | student_analytics | date | Max consecutive in period | ExportProgressService:600-625 |
| Overall Completion % | student_game_progress | level_scores | AVG(count(level_scores)) | ExportProgressService:195-220 |
| Overall Accuracy % | student_game_progress | level_scores | AVG(AVG(level_scores)) | ExportProgressService:212-220 |
| Badges Earned | student_badges | id | COUNT(*) in period | - |
| Status Flags | - | - | Computed from thresholds | ExportProgressService:686-717 |
| **GAME PROGRESS SHEET** |
| Student ID | - | - | Same as above | - |
| Game Key | games | name | Direct | - |
| Game Display Name | games | display_name | display_name ?? name | - |
| Levels Completed | student_game_progress | level_scores | count(level_scores) | ExportProgressService:283 |
| Levels Available | games | total_levels | Direct (default 10) | ExportProgressService:284 |
| Completion % | - | - | (levels_completed / total_levels) * 100 | ExportProgressService:288 |
| Highest Level Reached | student_game_progress | current_level | Direct | - |
| Best Score | student_game_progress | level_scores | MAX(level_scores) | ExportProgressService:286 |
| Avg Score | student_game_progress | level_scores | AVG(level_scores) | ExportProgressService:287 |
| Accuracy % | - | - | Same as Avg Score | ExportProgressService:289 |
| Attempts | - | - | Same as Levels Completed | - |
| Play Minutes (Game) | student_analytics | minutes_played, games_played | Distributed across games (BROKEN) | ExportProgressService:630-653 |
| Last Played | student_analytics | date, games_played | MAX(date WHERE game in games_played) (BROKEN) | ExportProgressService:658-676 |
| Class Avg Score | - | - | AVG(avg_score) for game across class | ExportProgressService:364-385 |
| Difference vs Class | - | - | student_avg - class_avg | ExportProgressService:298 |
| **BADGES SHEET** |
| Student ID | - | - | Same as above | - |
| Badge Name | student_badges | badge_name | Direct | - |
| Badge Type | student_badges | badge_type | Direct | - |
| Badge Level | student_badges | badge_level | Direct | - |
| Value | student_badges | value | Direct | - |
| Date Earned | student_badges | earned_at | Direct | - |
| **CLASS SUMMARY SHEET** |
| Classroom | classrooms | name | Direct or "All Classrooms" | - |
| Game Display Name | games | display_name | Direct | - |
| Active Students | - | - | COUNT(DISTINCT student_id) | - |
| Avg Completion % | - | - | AVG(completion_percent) | - |
| Avg Score | - | - | AVG(avg_score) | - |
| Avg Accuracy % | - | - | AVG(accuracy_percent) | - |

---

## Questions Answered

### "How is the Date Range chosen per student?"

**Answer:** It is NOT per-student. The date range is specified once per export request and applies to ALL students.

- start_date and end_date are request parameters
- Default: last 7 days
- ALL students get data filtered to the SAME date range
- Analytics query: `WHERE date BETWEEN start_date AND end_date`

### "Why do same student and game appear on several rows?"

**Answer:** They should NOT in the NEW export (Phase 2).

**Current Implementation (NEW):**
- Game Progress sheet: ONE row per (student_id, game_id)
- Deduplication query uses `whereNotExists` to keep only latest progress record
- File: ExportProgressService.php lines 104-119

**Old Implementation (REMOVED):**
- Had no deduplication
- Duplicates from upstream data corruption (63 duplicates exist in database)
- Result: Multiple rows for same student-game combination

**If you're still seeing duplicates:** The 63 database duplicates exist upstream, but export should deduplicate. Verify export is using NEW implementation.

### "How are Days Inactive, Weekly Progress Trend, Status Flags, Performance vs Class Average computed?"

**Days Inactive:** `now().diffInDays(last_active_date)` floored to integer  
- File: ExportProgressService.php lines 183-187
- Uses NOW, not end_date (may be inflated if export run days later)

**Weekly Progress Trend:** ❌ NOT FOUND IN NEW EXPORT  
- Not present in current export columns
- Was in old export spec but removed
- May have caused the `-642.6` values you saw

**Status Flags:** `computeFlags()` based on thresholds  
- File: ExportProgressService.php lines 686-717
- Thresholds in config/export_progress.php
- Logic documented above

**Performance vs Class Average:** `student_avg_score - class_avg_score`  
- File: ExportProgressService.php line 298
- Class average calculated in `calculateClassAverages()` lines 364-385

### "Why do Stars/Score Earned = High Score, Average Score = Accuracy, Total Attempts = Levels Completed?"

**Answer:** This describes the OLD export, which has been REMOVED.

**New Export (Phase 2):**
- Separate columns for each metric
- Best Score ≠ Avg Score
- Accuracy % = Avg Score (both are 0-100)
- Attempts = Levels Completed (true because each attempt = one level)

**Old Export (Removed):**
- Had column aliasing issues
- "Stars/Score Earned" and "High Score" were same column twice
- Same for other pairs
- **Status:** This export no longer exists

### "Where do 'Needs detailed tracking', 'N/A', and 'Level 1' come from?"

**Answer:** These are likely from the OLD export implementation.

**New Export:**
- "N/A" does not appear anywhere in code
- "Needs detailed tracking" does not appear
- "Level 1" would only appear if a student is on level 1

**If you see these in current exports:** You may be looking at cached/old export files.

### "How is response built - streamed or in memory?"

**Answer:** Built in memory, then streamed as single file.

**Process:**
1. Service loads ALL data into memory (6 queries)
2. Aggregates into arrays (students, game_progress, badges, etc.)
3. Passes arrays to Maatwebsite/Excel
4. Excel builds .xlsx file in memory
5. File written to temp directory
6. File streamed to browser as download
7. Temp file deleted

**NOT incremental:** Cannot stream rows as they're generated

**Memory limit:** php.ini memory_limit applies (typically 128MB-512MB)

### "What happens when exception occurs mid-export?"

**Answer:** Depends on when exception occurs.

**Before headers sent (service getData()):**
- Exception caught in controller
- Logged to storage/logs/laravel.log
- Returns JSON error response or redirect
- User sees error message

**After headers sent (during Excel generation):**
- Exception cannot be caught (output already started)
- Browser receives incomplete/corrupted .xlsx file
- Error logged to PHP error log
- User sees broken download

**Mitigation:**
- Service builds ALL data before calling Excel::download()
- Most errors caught early (validation, query errors)
- Excel generation rarely fails (data already validated)

---

## Performance Characteristics

**Query Count:** Always 6, regardless of student count  
**Execution Time:** ~100-500ms for 71 students (measured in Phase 2 testing)  
**Memory Usage:** ~2.2 KB per student + Excel overhead  
**Timeout:** Default 60 seconds (PHP max_execution_time)

**Largest Tested:** 71 students, 294 progress records, completed successfully

**Potential Issues:**
- Very large classrooms (500+ students) may hit memory limit
- Complex Excel formatting may slow generation
- Network issues may cause incomplete downloads

---

## Configuration

**File:** `config/export_progress.php`

```php
return [
    'default_days' => env('EXPORT_DEFAULT_DAYS', 7),
    
    'flags' => [
        'inactive_days' => 7,
        'low_accuracy' => 50,
        'needs_support_completion' => 30,
        'needs_support_sessions' => 3,
        'top_performer_accuracy' => 85,
        'top_performer_completion' => 80,
    ],
];
```

---

## Known Issues

1. **Play Minutes (Game) is NULL** - games_played contains names instead of IDs
2. **Last Played is NULL** - same root cause
3. **Upstream duplicates** - 63 duplicate progress records exist (deduplicated in export but affect raw counts)
4. **Duplicate badges** - 72 duplicate badges exist (not deduplicated in export)
5. **Days Inactive uses NOW** - should use end_date for consistency

---

**Next Section:** Configuration (Section 6)
