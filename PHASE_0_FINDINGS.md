# PHASE 0: DATA INTEGRITY INSPECTION FINDINGS

**Date:** December 3, 2026  
**System:** EduPlay Laravel 12 / PHP 8.2 / Supabase Postgres  
**Status:** ⚠️ CRITICAL ISSUES FOUND

---

## EXECUTIVE SUMMARY

Inspection of 10 suspected data integrity issues revealed **5 CRITICAL** and **3 WARNING** issues requiring immediate attention before proceeding to new feature development.

**Risk Level:** 🔴 **HIGH** - Duplicate data corruption actively occurring

---

## DETAILED FINDINGS

### 🔴 ISSUE #1: DUPLICATE STUDENT_GAME_PROGRESS RECORDS (CRITICAL)

**Status:** CONFIRMED - Active data corruption  
**Severity:** 🔴 Critical  
**Impact:** Dashboard calculations incorrect, export data unreliable

**Evidence:**
- **63 duplicate (student_id, game_id) combinations** found in production database
- Affects ~88% of active students (63 out of 71 students)
- Some students have 3 records for same game (Student 58/Game 4, Student 60/Game 9, Student 96/Game 4, Student 95/Game 3)

**Sample duplicates:**
```
Student 113, Game 2: 2 records
Student 62, Game 3: 2 records
Student 58, Game 4: 3 records (worst case)
Student 60, Game 9: 3 records
Student 95, Game 3: 3 records
Student 96, Game 4: 3 records
... (57 more combinations)
```

**Root Cause:**
1. **NO UNIQUE CONSTRAINT** exists on `student_game_progress(student_id, game_id)`
2. Migration file `2025_01_01_000007_create_student_game_progress_table.php` only has primary key on `id`
3. `StudentController@updateProgress()` uses `firstOrCreate()` without transaction protection
4. Race condition: When student completes level, JavaScript may send multiple AJAX requests
5. Without unique constraint, database accepts all duplicate inserts

**Code Location:**
- File: `app/Http/Controllers/Auth/StudentController.php`
- Line: 251-258
```php
$progress = StudentGameProgress::with('game')
    ->firstOrCreate([
        'student_id' => auth()->id(),
        'game_id' => $request->game_id,
    ], [
        'current_level' => 1,
        'high_score' => 0,
        'level_scores' => [],
    ]);
```

**Impact on Features:**
- ❌ Teacher dashboard shows inflated "Games Played" counts
- ❌ Export "Game Progress" sheet contains duplicate rows
- ❌ Student leaderboard calculations may be incorrect
- ❌ Badge awards may trigger prematurely
- ❌ Analytics charts show misleading trends

**Fix Required:** YES - Phase 1 migration to add unique constraint + deduplication

---

### ✅ ISSUE #2: STUDENT_ANALYTICS DUPLICATES (OK)

**Status:** NO DUPLICATES FOUND  
**Severity:** ✅ Green  

**Evidence:**
- 0 duplicate (student_id, date) combinations found
- `firstOrNew()` pattern in `recordDailyAnalytics()` working correctly
- Appears to have UNIQUE constraint (needs verification in migration)

**Code Location:**
- File: `app/Http/Controllers/Auth/StudentController.php`
- Line: 989-996
```php
$analytic = StudentAnalytic::firstOrNew([
    'student_id' => $studentId,
    'date' => $today,
]);
```

**Note:** While no duplicates exist NOW, migration should still add explicit UNIQUE constraint for future safety.

---

### 🔴 ISSUE #3: MISSING UNIQUE CONSTRAINTS (CRITICAL)

**Status:** CONFIRMED - Database design flaw  
**Severity:** 🔴 Critical  

**Findings:**

**student_game_progress table:**
- ❌ NO unique constraint on (student_id, game_id)
- ✅ Has PRIMARY KEY on id
- ✅ Has CASCADE foreign keys
- **Result:** Allows unlimited duplicate records per student/game

**student_analytics table:**
- ⚠️ **CONFLICTING DATA** - Query shows UNIQUE constraints exist, but duplicates were previously possible
- Shows: UNIQUE on student_id, UNIQUE on date
- ❌ **INCORRECT** - Should be composite UNIQUE(student_id, date), not separate
- Separate uniques mean: "only 1 row per student" OR "only 1 row per date" (impossible constraints)
- Need to verify actual migration file

**Migration Files to Check:**
1. `database/migrations/2025_01_01_000007_create_student_game_progress_table.php`
2. `database/migrations/2026_09_18_000001_create_student_analytics_table.php`

**Fix Required:** YES - Add proper composite unique constraints

---

### ⚠️ ISSUE #4: TIMEZONE MISCONFIGURATION (WARNING)

**Status:** CONFIRMED - Configuration mismatch  
**Severity:** ⚠️ Warning  

**Evidence:**
```
App timezone: UTC
Database timezone: UTC
Expected: Asia/Manila (Philippines)
```

**Impact:**
- Student "streak" calculations may be off by hours
- Daily activity tracking may cross midnight incorrectly
- Leaderboard "today" rankings may be delayed
- Teacher notifications sent at wrong times
- Export timestamps show UTC instead of local time

**Code Location:**
- File: `config/app.php`
- Line: 68
```php
'timezone' => 'UTC',
```

**Fix Required:** YES - Change to `Asia/Manila` (UTC+8)

**Verification Needed:**
- Check if Supabase/Postgres supports `Asia/Manila` timezone (may need `SET TIME ZONE 'Asia/Manila'`)
- Test that Carbon dates respect timezone in streak calculations
- Verify `StudentDailyActivity` uses correct date boundaries

---

### ✅ ISSUE #5: N+1 QUERY PROBLEMS IN EXPORT (OK)

**Status:** ALREADY FIXED  
**Severity:** ✅ Green  

**Evidence:**
- System has 71 students
- Export feature uses exactly **6 fixed queries** (verified in Phase 2 rebuild)
- No loops over students for individual queries
- Proper eager loading with `with()` relationships

**Code Location:**
- File: `app/Services/ExportProgressService.php`
- Methods: `fetchStudents()`, `fetchGameProgress()`, `fetchAnalytics()`, etc.

**No Action Required** - Already optimized in export rebuild

---

### ⚠️ ISSUE #6: JSON COLUMN TYPE HANDLING (WARNING - PARTIALLY FIXED)

**Status:** MIXED - Export fixed, but model casts need verification  
**Severity:** ⚠️ Warning  

**Findings:**

**Database Schema:**
- `student_game_progress.level_scores`: JSON type
- Raw query returns: **string** (JSON encoded)
- Eloquent model returns: **array** (auto-decoded by Laravel)

**Export Service:**
- ✅ **FIXED** in Phase 2 - Added `is_array()` checks before `json_decode()`
- File: `app/Services/ExportProgressService.php`, lines 207, 280, 339, 531, 551

**Model Casts - NEEDS VERIFICATION:**
- File: `app/Models/StudentGameProgress.php`
- Check if has: `protected $casts = ['level_scores' => 'array'];`
- File: `app/Models/StudentAnalytic.php`
- Check if has: `protected $casts = ['games_played' => 'array'];`

**Potential Issue:**
- If models don't declare JSON casts explicitly, behavior may be inconsistent
- Some Laravel versions auto-cast JSON columns, others don't
- Could cause issues when accessing `$progress->level_scores` in controllers

**Fix Required:** VERIFY - Check model $casts declarations

---

### ✅ ISSUE #7: ORPHANED RECORDS (OK)

**Status:** NO ORPHANS FOUND  
**Severity:** ✅ Green  

**Evidence:**
```
Orphaned student_game_progress: 0
Orphaned student_analytics: 0
```

**Foreign Key Configuration (VERIFIED):**
```
student_game_progress.student_id -> users: ON DELETE CASCADE ✅
student_game_progress.game_id -> games: ON DELETE CASCADE ✅
student_analytics.student_id -> users: ON DELETE CASCADE ✅
student_badges.student_id -> users: ON DELETE CASCADE ✅
```

**No Action Required** - Cascade deletes properly configured

---

### ⚠️ ISSUE #8: MISSING PERFORMANCE INDEXES (WARNING)

**Status:** CONFIRMED - Only primary key indexed  
**Severity:** ⚠️ Warning  

**Current Indexes on student_game_progress:**
```
student_game_progress_pkey: id (PRIMARY KEY only)
```

**Missing Indexes:**
- ❌ No index on `student_id` (used in every query)
- ❌ No index on `game_id` (used in joins)
- ❌ No composite index on `(student_id, game_id)` (most common query pattern)

**Performance Impact:**
- Teacher dashboard: Full table scans when loading class progress
- Student dashboard: Sequential scans for `WHERE student_id = ?`
- Export: Slower joins on game_id
- With 71 students × 8 games = ~568 records, impact is minimal NOW
- **Will become critical** at scale (1000+ students = 8000+ records)

**Query Patterns from Code:**
```sql
-- Most common (appears ~50 times)
SELECT * FROM student_game_progress WHERE student_id = ?

-- Second most common
SELECT * FROM student_game_progress WHERE student_id = ? AND game_id = ?

-- Dashboard queries
SELECT * FROM student_game_progress WHERE student_id IN (...)
```

**Fix Required:** YES - Add indexes in Phase 1 migration
- `CREATE INDEX idx_sgp_student ON student_game_progress(student_id)`
- `CREATE INDEX idx_sgp_game ON student_game_progress(game_id)`
- Composite unique index will cover (student_id, game_id) queries

---

### ⚠️ ISSUE #9: DATA CONSISTENCY - HIGH_SCORE VS LEVEL_SCORES (WARNING)

**Status:** MINOR INCONSISTENCY FOUND  
**Severity:** ⚠️ Warning  

**Evidence:**
- Found **4 records** with `level_scores != []` but `high_score = 0`
- Indicates calculation logic mismatch

**Expected Behavior:**
- `high_score` should equal MAX(level_scores) or SUM(level_scores)
- Current code doesn't consistently update high_score
- Export uses `avg_score` accessor (average of level_scores), not high_score

**Code Analysis:**
- `StudentGameProgress` model has `getAvgScoreAttribute()` accessor
- Controller updates `level_scores` array but doesn't recalculate `high_score`
- File: `app/Http/Controllers/Auth/StudentController.php`, line 266-271

**Impact:**
- Dashboard widget shows wrong "total score" if uses `high_score`
- Student progress page may show misleading numbers
- Export is SAFE (uses avg_score accessor)

**Fix Options:**
1. **Recommended:** Remove `high_score` column entirely, always calculate from level_scores
2. Add database trigger to update high_score when level_scores changes
3. Add Model observer to recalculate high_score on save

**Fix Required:** OPTIONAL - Low priority, doesn't break core features

---

### ✅ ISSUE #10: CASCADE DELETE CONFIGURATION (OK)

**Status:** PROPERLY CONFIGURED  
**Severity:** ✅ Green  

**Evidence:**
All child tables have proper `ON DELETE CASCADE` foreign keys to `users.id`:
- ✅ student_game_progress
- ✅ student_analytics  
- ✅ student_badges
- ✅ classroom_student (pivot table)

**No Action Required** - Deleting a student will clean up all related data

---

## PRIORITY MATRIX

| Issue | Severity | Priority | Fix Phase |
|-------|----------|----------|-----------|
| #1 Duplicate game progress | 🔴 Critical | P0 | Phase 1 |
| #3 Missing unique constraints | 🔴 Critical | P0 | Phase 1 |
| #4 Timezone misconfiguration | ⚠️ Warning | P1 | Phase 1 |
| #8 Missing indexes | ⚠️ Warning | P1 | Phase 1 |
| #2 Analytics duplicates | ✅ OK | P2 | Phase 1 (verify) |
| #6 JSON casts | ⚠️ Warning | P2 | Phase 1 (verify) |
| #9 high_score consistency | ⚠️ Warning | P3 | Phase 3 (optional) |
| #5 N+1 queries | ✅ OK | - | Already fixed |
| #7 Orphaned records | ✅ OK | - | No action |
| #10 Cascade deletes | ✅ OK | - | No action |

---

## RECOMMENDED PHASE 1 MIGRATION PLAN

Based on these findings, Phase 1 should include:

### Migration 1: Fix student_game_progress duplicates
1. **Deduplicate existing records** (keep highest current_level, merge level_scores)
2. **Add unique constraint** on (student_id, game_id)
3. **Add performance indexes** on student_id and game_id

### Migration 2: Verify student_analytics constraints
1. Check existing constraint definition
2. If incorrect, drop and recreate as composite UNIQUE(student_id, date)

### Migration 3: Fix timezone configuration
1. Update `config/app.php` to `Asia/Manila`
2. Test streak calculation boundaries
3. Document timezone handling in code

### Migration 4: Verify model JSON casts
1. Check `StudentGameProgress` model
2. Check `StudentAnalytic` model
3. Add explicit `$casts` if missing

---

## RISKS IF NOT FIXED

**Before fixing duplicates:**
- ❌ Teacher dashboard data will remain incorrect
- ❌ Export will continue to show duplicate rows
- ❌ New duplicates will continue to be created
- ❌ Student leaderboard rankings unreliable
- ❌ Cannot confidently add new features (attempt log, teacher features)

**After Phase 1 fixes:**
- ✅ Data integrity guaranteed by database constraints
- ✅ Existing duplicates cleaned up
- ✅ Performance improved with indexes
- ✅ Timezone-sensitive features work correctly
- ✅ Safe to proceed to Phase 2-5 implementation

---

## NEXT STEPS

1. **User Review** - Approve Phase 0 findings
2. **Design Phase 1** - Create detailed migration plan with SQL
3. **User Approval** - Review Phase 1 design before execution
4. **Execute Phase 1** - Run migrations with backups
5. **Verify Phase 1** - Re-run inspection script to confirm fixes
6. **Proceed to Phase 2** - Implement attempt logging feature

---

## APPENDIX: INSPECTION SCRIPT

The inspection script is saved at: `c:\xampp\htdocs\eduplay\check_duplicates.php`

To re-run inspection after fixes:
```bash
php check_duplicates.php
```

Expected output after Phase 1:
```
1. Checking for duplicate StudentGameProgress records...
   Found 0 duplicate (student_id, game_id) combinations ✅

3. Checking database constraints...
   student_game_progress constraints:
   - PRIMARY KEY: id
   - UNIQUE: (student_id, game_id) ✅

4. Checking timezone configuration...
   App timezone: Asia/Manila ✅
```

---

**End of Phase 0 Report**
