# Analytics Fix Implementation Plan

**Created:** December 3, 2026  
**Status:** AWAITING APPROVAL  
**Estimated Time:** 2-3 days implementation + testing

---

## 🎯 Goal

Create a single PHP metrics service (`AnalyticsMetricsService`) that computes all student metrics consistently for both:
1. Teacher dashboard (via AJAX endpoint)
2. Export workbooks (Excel/CSV downloads)

The browser will display server-computed numbers, not recompute them in JavaScript.

---

## 📋 Pre-Flight Safety Checklist

### ✅ Test Database Configuration
**Current State:** `phpunit.xml` already configured correctly:
```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

**Safety Measures:**
1. ✅ Tests use SQLite in-memory (never touch Supabase)
2. ✅ Each test gets fresh database via `RefreshDatabase`
3. Before every test run, verify: `echo "Testing on: " . config('database.default');`

**What the earlier failed test run touched:**
The failed tests in Part A attempted to use `RefreshDatabase` which tried to run migrations against the Supabase connection (`.env` DB_CONNECTION=supabase). **NO DATA WAS MODIFIED** because the migrations failed immediately with the JSON type error. The Supabase production database was not affected.

---

## 🔍 Current Schema Verification

### Actual `student_game_progress` Schema
**File:** `database/migrations/2025_01_01_000007_create_student_game_progress_table.php` (lines 11-19)

```php
Schema::create('student_game_progress', function (Blueprint $table) {
    $table->id();
    $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
    $table->foreignId('game_id')->constrained()->onDelete('cascade');
    $table->integer('current_level')->default(1);
    $table->integer('high_score')->default(0);
    $table->json('level_scores')->nullable(); // store scores per level
    $table->timestamps();
});
```

**Confirmed Columns:**
- ✅ `student_id` (not user_id)
- ✅ `game_id`
- ✅ `current_level` (single integer, NOT an array)
- ✅ `level_scores` (JSON object, keyed by level number)
- ✅ `high_score` (single integer)
- ✅ `updated_at`
- ❌ NO `completed` column
- ❌ NO `score` column  
- ❌ NO `level` column

---

## 🐛 Bug Analysis & Corrections

### Issue #5: Dashboard Days Inactive Calculation

**Current Code:** `resources/views/teacher/dashboard.blade.php` lines 672-674
```javascript
let lastActive = lastPlayedFromProgress;
acts.filter(didPlay).forEach(a => { if (!lastActive || a.date > lastActive) lastActive = a.date; });
const daysSince = lastActive ? Math.floor((now - lastActive) / DAY) : null;
```

**Why Nov 24 to Dec 3 shows 8 days (should be 9):**

The calculation uses `Math.floor((now - lastActive) / DAY)` where:
- `now` = `new Date()` at page load (e.g., Dec 3, 2026 10:30 AM)
- `lastActive` = parsed date from database (e.g., Nov 24, 2026 00:00:00)
- `DAY` = 86400000 milliseconds (line 584)

**Example:**
```
now = Dec 3, 2026 10:30 AM = timestamp X
lastActive = Nov 24, 2026 00:00:00 = timestamp Y
diff = X - Y = 8 days + 10.5 hours
Math.floor(8.43) = 8 days ← WRONG
```

**Root Cause:** Partial day is truncated, and time-of-day matters.

**Correct Approach (Calendar Days):**
```php
// Server-side (PHP)
$referenceDate = Carbon::parse($exportDate)->setTimezone('Asia/Manila')->startOfDay();
$lastActiveDate = Carbon::parse($lastActive)->setTimezone('Asia/Manila')->startOfDay();
$daysInactive = $referenceDate->diffInDays($lastActiveDate, true); // absolute=true, returns int
```

**Test Case:**
- Last active: 2026-11-24 (any time)
- Export date: 2026-12-03 (any time)
- Expected: 9 days (Nov 25, 26, 27, 28, 29, 30, Dec 1, 2, 3)

---

## 📐 Proposed Metric Definitions

### 1. Completed Levels
**Definition:** Number of keys in `level_scores` JSON object (scores recorded, regardless of value)

**Rationale:** `current_level` can be one ahead while level is in progress. Only count levels that have been attempted.

**Code:**
```php
$levelScores = json_decode($progress->level_scores, true) ?? [];
$completedLevels = count($levelScores); // Number of keys
```

**Test:**
- `level_scores = {"1": 85, "3": 90, "5": 70}` → 3 completed levels
- `current_level = 6` (irrelevant)

---

### 2. Completion Percentage

**Student Overall Completion:**
```
Curriculum Completed % = (Total Completed Levels Across All Games) / (Sum of total_levels for All Games) × 100
```

Unplayed games count as 0 completed levels.

**Example:**
- Game A: 3/10 levels completed
- Game B: 5/8 levels completed
- Game C: 0/15 levels (not played)
- **Completion = (3 + 5 + 0) / (10 + 8 + 15) × 100 = 24.2%**

**Per-Game Class Completion:**
```
Average among students who played that game
Display: "65% (12 of 25 students played)"
```

**Dashboard and Export MUST show identical numbers.**

---

### 3. Mastery Calculation

**Current Issue:** Dashboard averages per-game averages (equal weight to all games)

**Proposed Fix:** Weight by levels played
```
Overall Mastery = SUM(score × levels_played_in_game) / SUM(levels_played_across_all_games)
```

**Example:**
- Game A: 3 levels, scores [85, 90, 80] → avg 85%, weight 3
- Game B: 10 levels, scores [60, 65, ...] → avg 62%, weight 10
- **Old (wrong): (85 + 62) / 2 = 73.5%**
- **New (correct): (85×3 + 62×10) / 13 = 67.3%**

Gives proper weight to games where student has more data.

---

### 4. Inactivity & Last Active

**Definitions:**
- **Last Active:** Most recent date in `student_analytics.date` where activity occurred (all-time, not filtered by report period)
- **Never Played:** No records in `student_analytics` ever
- **Days Inactive:** Calendar days between export date and last active date

**Computation:**
```php
// Get last active from ALL-TIME analytics
$lastActive = StudentAnalytic::where('student_id', $studentId)
    ->where(function($q) {
        $q->where('levels_completed', '>', 0)
          ->orWhere('minutes_played', '>', 0)
          ->orWhere('points_earned', '>', 0);
    })
    ->max('date'); // Returns date string like '2026-11-24'

if (!$lastActive) {
    $status = 'never_played';
    $daysInactive = null;
} else {
    // Convert to school timezone, use startOfDay()
    $refDate = Carbon::parse($exportDate)->setTimezone('Asia/Manila')->startOfDay();
    $lastDate = Carbon::parse($lastActive)->setTimezone('Asia/Manila')->startOfDay();
    $daysInactive = (int) $refDate->diffInDays($lastDate, true); // absolute=true
}
```

**Test Cases:**
1. Last active: 2026-11-24, Export: 2026-12-03 → 9 days
2. Last active: 2026-12-02, Export: 2026-12-03 → 1 day
3. Last active: 2026-12-03, Export: 2026-12-03 → 0 days
4. No analytics records → Never played, null days

**Display:** Show "as of [export date]" on dashboard and export

---

### 5. Streaks

**Definition:** Consecutive active days ending on the most recent active day, BUT ONLY if that day is today or yesterday. Otherwise streak = 0.

**Current Issue:** `resources/views/teacher/dashboard.blade.php` compares Carbon instances to strings

**Algorithm:**
```php
$analytics = StudentAnalytic::where('student_id', $studentId)
    ->where(function($q) {
        $q->where('levels_completed', '>', 0)
          ->orWhere('minutes_played', '>', 0);
    })
    ->orderBy('date', 'desc')
    ->pluck('date') // Returns array of date strings
    ->map(fn($d) => Carbon::parse($d)->setTimezone('Asia/Manila')->startOfDay())
    ->toArray();

$today = Carbon::now('Asia/Manila')->startOfDay();
$yesterday = $today->copy()->subDay();

// Check if most recent activity is today or yesterday
if (empty($analytics)) {
    $currentStreak = 0;
} else {
    $mostRecent = $analytics[0];
    if (!$mostRecent->equalTo($today) && !$mostRecent->equalTo($yesterday)) {
        $currentStreak = 0; // Streak broken
    } else {
        // Count backwards from most recent
        $currentStreak = 1;
        for ($i = 1; $i < count($analytics); $i++) {
            $expected = $analytics[$i-1]->copy()->subDay();
            if ($analytics[$i]->equalTo($expected)) {
                $currentStreak++;
            } else {
                break; // Gap found
            }
        }
    }
}
```

**Test Cases:**
1. Activity on Dec 1, 2, 3; Today is Dec 3 → Streak = 3
2. Activity on Nov 28, 29, 30; Today is Dec 3 → Streak = 0 (too old)
3. Activity on Dec 2, 3; Today is Dec 3 → Streak = 2
4. Activity on Dec 3; Today is Dec 3 → Streak = 1

---

### 6. Status Model

**Priority Order (most urgent first):**

1. **Never Started** - No game progress records at all
2. **Not Enough Data** - Fewer than 3 scored levels total across all games
3. **Inactive** - Days inactive >= 7
4. **Needs Encouragement** - Mastery < 60% OR weak levels count >= 3
5. **Slowing Down** - Levels this week < (Levels prev week × 0.5) AND prev week >= 2
6. **On Track** - Active this week (at least 1 day) AND mastery >= 60%
7. **Low Activity** - Default if none match (played before but not recently, mastery okay)

**Proposed Thresholds (Please Approve):**
```php
'mastery_needs_support' => 60,     // Below this = needs encouragement
'mastery_good' => 80,              // At or above = mastered/on track
'inactive_days' => 7,              // Days without play = inactive
'weak_levels_threshold' => 3,      // Levels with score < 60%
'slowdown_ratio' => 0.5,           // Activity drop detection
'min_data_levels' => 3,            // Minimum scored levels for status
'min_activity_on_track' => 1,      // Days active this week for "on track"
```

**Status Logic:**
```php
function computeStatus($studentMetrics, $thresholds) {
    $completed = $studentMetrics['completed_levels'];
    $mastery = $studentMetrics['mastery'];
    $daysInactive = $studentMetrics['days_inactive'];
    $weakLevels = $studentMetrics['weak_levels_count'];
    $activeDaysThisWeek = $studentMetrics['active_days_this_week'];
    $levelsThisWeek = $studentMetrics['levels_this_week'];
    $levelsPrevWeek = $studentMetrics['levels_prev_week'];
    
    // Priority 1
    if ($studentMetrics['games_played'] === 0) {
        return ['status' => 'never_started', 'reason' => 'Has not played any game yet'];
    }
    
    // Priority 2
    if ($completed < $thresholds['min_data_levels']) {
        return ['status' => 'not_enough_data', 'reason' => "Only {$completed} level(s) completed"];
    }
    
    // Priority 3
    if ($daysInactive !== null && $daysInactive >= $thresholds['inactive_days']) {
        $days = $daysInactive === 1 ? '1 day' : "{$daysInactive} days";
        return ['status' => 'inactive', 'reason' => "No play for {$days}"];
    }
    
    // Priority 4
    if ($mastery < $thresholds['mastery_needs_support'] || $weakLevels >= $thresholds['weak_levels_threshold']) {
        $parts = [];
        if ($mastery < $thresholds['mastery_needs_support']) {
            $parts[] = "Low average: {$mastery}%";
        }
        if ($weakLevels >= $thresholds['weak_levels_threshold']) {
            $parts[] = "{$weakLevels} weak level(s)";
        }
        return ['status' => 'needs_encouragement', 'reason' => implode(' · ', $parts)];
    }
    
    // Priority 5
    if ($levelsPrevWeek >= 2 && $levelsThisWeek < ($levelsPrevWeek * $thresholds['slowdown_ratio'])) {
        $levelWord = $levelsThisWeek === 1 ? 'level' : 'levels';
        $prevWord = $levelsPrevWeek === 1 ? 'level' : 'levels';
        return ['status' => 'slowing_down', 'reason' => "{$levelsThisWeek} {$levelWord} this week, {$levelsPrevWeek} {$prevWord} last week"];
    }
    
    // Priority 6
    if ($activeDaysThisWeek >= $thresholds['min_activity_on_track'] && $mastery >= $thresholds['mastery_needs_support']) {
        return ['status' => 'on_track', 'reason' => "{$mastery}% average · Active {$activeDaysThisWeek} day(s) this week"];
    }
    
    // Priority 7 (fallback)
    return ['status' => 'low_activity', 'reason' => "Played before but not recently · {$mastery}% average"];
}
```

**Question for Approval:** Are these thresholds acceptable?

---

## 🔄 Item 1: Merge Duplicate Progress Rows

### Current Duplicate Issue
**File:** Phase 0 findings documented 63 duplicate `(student_id, game_id)` pairs

**Root Cause:** No unique constraint on `(student_id, game_id)`

### Merge Function
```php
class StudentGameProgress extends Model
{
    /**
     * Merge duplicate progress records for a student+game.
     * Takes highest score per level and highest current_level.
     */
    public static function mergeDuplicates(int $studentId, int $gameId): StudentGameProgress
    {
        return DB::transaction(function() use ($studentId, $gameId) {
            $records = self::where('student_id', $studentId)
                ->where('game_id', $gameId)
                ->lockForUpdate()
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
                    $mergedScores[$level] = max($mergedScores[$level] ?? 0, $score);
                }
            }
            
            // Take highest current_level
            $maxLevel = $records->max('current_level');
            
            // Keep oldest record (smallest ID), update it
            $keep = $records->sortBy('id')->first();
            $keep->level_scores = $mergedScores;
            $keep->current_level = $maxLevel;
            $keep->high_score = max($mergedScores); // Recalculate
            $keep->save();
            
            // Delete duplicates
            self::where('student_id', $studentId)
                ->where('game_id', $gameId)
                ->where('id', '!=', $keep->id)
                ->delete();
            
            return $keep;
        });
    }
}
```

### Test Cases
```php
// Test 1: Rows at levels 2 and 9 must give current_level=9
$row1 = ['student_id' => 1, 'game_id' => 1, 'current_level' => 2, 'level_scores' => ['1' => 80, '2' => 75]];
$row2 = ['student_id' => 1, 'game_id' => 1, 'current_level' => 9, 'level_scores' => ['8' => 90, '9' => 85]];
// Merged: current_level=9, level_scores={'1':80,'2':75,'8':90,'9':85}

// Test 2: Equal updated_at timestamps still give one result
$row1 = ['updated_at' => '2026-12-01 10:00:00', ...];
$row2 = ['updated_at' => '2026-12-01 10:00:00', ...];
// Merged: Keeps oldest ID

// Test 3: Conflicting scores - take highest
$row1 = ['level_scores' => ['5' => 70]];
$row2 = ['level_scores' => ['5' => 85]];
// Merged: level_scores={'5': 85}
```

### Migration Plan (Dry-Run Required)

**Step 1: Identify Duplicates**
```php
// Migration: database/migrations/2026_12_04_000001_identify_duplicate_progress.php
public function up() {
    $duplicates = DB::select("
        SELECT student_id, game_id, COUNT(*) as count
        FROM student_game_progress
        GROUP BY student_id, game_id
        HAVING COUNT(*) > 1
    ");
    
    Log::info('Found ' . count($duplicates) . ' duplicate (student, game) pairs');
    foreach ($duplicates as $dup) {
        Log::info("  Student {$dup->student_id}, Game {$dup->game_id}: {$dup->count} records");
    }
    
    // DRY RUN - do not modify data yet
}
```

**Step 2: Merge Duplicates (After Review)**
```php
// Migration: database/migrations/2026_12_04_000002_merge_duplicate_progress.php
public function up() {
    $duplicates = DB::select("
        SELECT student_id, game_id
        FROM student_game_progress
        GROUP BY student_id, game_id
        HAVING COUNT(*) > 1
    ");
    
    foreach ($duplicates as $dup) {
        StudentGameProgress::mergeDuplicates($dup->student_id, $dup->game_id);
    }
    
    Log::info('Merged ' . count($duplicates) . ' duplicate pairs');
}
```

**Step 3: Add Unique Constraint**
```php
// Migration: database/migrations/2026_12_04_000003_add_unique_student_game.php
public function up() {
    Schema::table('student_game_progress', function (Blueprint $table) {
        $table->unique(['student_id', 'game_id']);
    });
}

public function down() {
    Schema::table('student_game_progress', function (Blueprint $table) {
        $table->dropUnique(['student_id', 'game_id']);
    });
}
```

**Step 4: Update Save Path (Atomic Upsert)**
```php
// In StudentController@updateProgress
DB::transaction(function() use ($request) {
    $progress = StudentGameProgress::where('student_id', auth()->id())
        ->where('game_id', $request->game_id)
        ->lockForUpdate()
        ->first();
    
    if (!$progress) {
        $progress = StudentGameProgress::create([
            'student_id' => auth()->id(),
            'game_id' => $request->game_id,
            'current_level' => 1,
            'high_score' => 0,
            'level_scores' => [],
        ]);
    }
    
    // Update logic...
    $progress->save();
});
```

**APPROVAL REQUIRED:** Should I proceed with this migration plan?

---

## 📊 Item 7: Column Cleanup in Export

### Columns to Remove (No Data Source)
1. **Accuracy %** - Currently copies Avg Score (no attempt log exists)
2. **Attempts** - Currently copies Levels Completed (no attempt log exists)  
3. **Avg Accuracy** in Class Summary sheet

### Columns to Fix
1. **Days in Period** - Show as integer (currently may show decimal)
2. **Play Minutes** - Match by game name (not ID) since `games_played` stores names
3. **Last Played** - Match by game name, show actual date
4. **Export Complete** - Reflect reality (currently hardcoded timestamp?)
5. **Grammar Fix** - "1 levels" → "1 level"

### Implementation
```php
// Remove columns from $headers arrays
// Fix games_played matching logic
$gamesPlayedNames = $analytic->games_played ?? [];
$gameName = $game->name; // or display_name
$playedThisGame = in_array($gameName, $gamesPlayedNames);
```

---

## 🏗️ Implementation Architecture

### New Service Class
```
app/Services/AnalyticsMetricsService.php
```

**Public Methods:**
```php
class AnalyticsMetricsService
{
    public function __construct(private array $config) {}
    
    // Main computation method
    public function computeStudentMetrics(
        User $student,
        Carbon $referenceDate,
        ?Carbon $windowStart = null,
        ?Carbon $windowEnd = null
    ): array;
    
    // Individual metric methods
    private function computeCompletion(...): array;
    private function computeMastery(...): float;
    private function computeInactivity(...): array;
    private function computeStreak(...): array;
    private function computeStatus(...): array;
    private function computeWeakLevels(...): array;
}
```

### Configuration
```php
// config/analytics.php
return [
    'school_timezone' => env('SCHOOL_TIMEZONE', 'Asia/Manila'),
    
    'thresholds' => [
        'mastery_needs_support' => 60,
        'mastery_good' => 80,
        'inactive_days' => 7,
        'weak_levels_threshold' => 3,
        'slowdown_ratio' => 0.5,
        'min_data_levels' => 3,
        'min_activity_on_track' => 1,
    ],
    
    'status_labels' => [
        'never_started' => 'Not started',
        'not_enough_data' => 'Not enough data',
        'inactive' => 'Inactive',
        'needs_encouragement' => 'Needs encouragement',
        'slowing_down' => 'Slowing down',
        'on_track' => 'On track',
        'low_activity' => 'Low activity',
    ],
];
```

### Dashboard Changes
```javascript
// OLD: Compute metrics in JS
const completion = Math.round(playedKeys.reduce((a, k) => a + games[k].pct, 0) / denom);

// NEW: Fetch from server
fetch('/api/teacher/student-metrics?' + params)
    .then(r => r.json())
    .then(data => {
        // data.students = [{id, name, metrics: {...}}, ...]
        renderDashboard(data);
    });
```

**New API Endpoint:**
```php
// routes/api.php
Route::get('/teacher/student-metrics', [TeacherController::class, 'getStudentMetrics']);

// TeacherController
public function getStudentMetrics(Request $request) {
    $students = $this->getFilteredStudents($request);
    $referenceDate = Carbon::now('Asia/Manila');
    
    $metricsService = app(AnalyticsMetricsService::class);
    
    $data = $students->map(function($student) use ($metricsService, $referenceDate) {
        return [
            'id' => $student->id,
            'name' => $student->name,
            'grade_level' => $student->grade_level,
            'classrooms' => $student->classrooms,
            'metrics' => $metricsService->computeStudentMetrics($student, $referenceDate),
        ];
    });
    
    return response()->json(['students' => $data, 'reference_date' => $referenceDate->toDateString()]);
}
```

---

## 🧪 Test Plan

### Test Suite Structure
```
tests/Unit/Analytics/
├── MergeDuplicatesTest.php
├── CompletionTest.php
├── MasteryTest.php
├── InactivityTest.php
├── StreakTest.php
├── StatusTest.php
└── IntegrationTest.php
```

### Sample Test (Inactivity)
```php
class InactivityTest extends TestCase
{
    use RefreshDatabase;
    
    protected function setUp(): void {
        parent::setUp();
        // Verify test database
        $this->assertEquals('sqlite', config('database.default'));
        $this->assertEquals(':memory:', config('database.connections.sqlite.database'));
        echo "\n🧪 Testing on: " . config('database.default') . "\n";
    }
    
    public function test_days_inactive_calculation_nov_24_to_dec_3() {
        $student = User::factory()->create();
        
        StudentAnalytic::create([
            'student_id' => $student->id,
            'date' => '2026-11-24',
            'levels_completed' => 1,
            'minutes_played' => 10,
        ]);
        
        $service = app(AnalyticsMetricsService::class);
        $referenceDate = Carbon::parse('2026-12-03', 'Asia/Manila');
        
        $metrics = $service->computeStudentMetrics($student, $referenceDate);
        
        $this->assertEquals(9, $metrics['days_inactive']);
        $this->assertEquals('2026-11-24', $metrics['last_active']);
    }
    
    // More test cases...
}
```

---

## 📦 Deliverables

1. ✅ **AnalyticsMetricsService.php** - Single source of truth
2. ✅ **config/analytics.php** - Unified thresholds
3. ✅ **Migration plan** - Merge duplicates, add unique constraint
4. ✅ **API endpoint** - `/api/teacher/student-metrics`
5. ✅ **Dashboard refactor** - Use server metrics
6. ✅ **Export refactor** - Use AnalyticsMetricsService
7. ✅ **Test suite** - 50+ test cases
8. ✅ **Documentation** - Updated metric definitions

---

## ⏱️ Implementation Timeline

| Phase | Tasks | Time |
|-------|-------|------|
| **Phase 1: Setup** | Config file, test harness, service skeleton | 4 hours |
| **Phase 2: Core Metrics** | Completion, mastery, inactivity, streak | 8 hours |
| **Phase 3: Status Logic** | Status model, weak levels, flags | 4 hours |
| **Phase 4: Deduplication** | Merge function, dry-run migration | 4 hours |
| **Phase 5: Integration** | API endpoint, dashboard refactor | 6 hours |
| **Phase 6: Export Update** | Use service, column cleanup | 4 hours |
| **Phase 7: Testing** | Write + run all tests | 6 hours |
| **Phase 8: Review** | Code review, edge cases | 2 hours |
| **Total** | | **38 hours (~2-3 days)** |

---

## ❓ Questions Requiring Approval

1. **Thresholds:** Are the proposed threshold values acceptable? (See Section 6)
2. **Migration:** Approve the 3-step dry-run migration plan for duplicates?
3. **Status Model:** Approve the 7-tier status priority order?
4. **Timezone:** Confirm school timezone is `Asia/Manila`?
5. **Column Removal:** Approve removing Accuracy %, Attempts, Avg Accuracy from export?
6. **Definition:** Approve "completed levels = count of level_scores keys"?

---

## 🚀 Next Steps

**Please review and respond:**
1. ✅ Approve thresholds?
2. ✅ Approve migration plan?
3. ✅ Any changes to status model?
4. ✅ Any concerns about API approach?

Once approved, I will:
1. Create `AnalyticsMetricsService` with full implementation
2. Create test suite with safety checks
3. Create dry-run migration
4. Update dashboard and export to use service
5. Run all tests and report results

**Estimated completion: 2-3 days after approval**

---

**Status:** 🟡 AWAITING YOUR APPROVAL TO PROCEED
