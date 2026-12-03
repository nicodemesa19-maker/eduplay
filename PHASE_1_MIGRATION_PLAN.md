# PHASE 1: DATA INTEGRITY FIXES - MIGRATION PLAN

**Date:** December 3, 2026  
**Status:** 📋 AWAITING APPROVAL  
**Risk Level:** 🟡 MEDIUM (read-write operations, requires backup)

---

## OVERVIEW

This plan addresses the 5 critical/warning issues found in Phase 0:
1. 🔴 Deduplicate 63 duplicate `student_game_progress` records
2. 🔴 Add unique constraint to prevent future duplicates
3. ⚠️ Add performance indexes
4. ⚠️ Fix timezone configuration
5. ✅ Verify model integrity

**Estimated Time:** 10-15 minutes (mostly deduplication)  
**Downtime Required:** NO (operations are non-blocking)  
**Backup Required:** YES (before deduplication)

---

## PRE-MIGRATION CHECKLIST

### 1. Create Database Backup
```bash
# Option 1: If using local Postgres
pg_dump -U your_username -d eduplay_db > backup_phase1_$(date +%Y%m%d_%H%M%S).sql

# Option 2: If using Supabase, use their dashboard
# Go to: Database > Backups > Create Backup
```

### 2. Verify Current State
```bash
php check_duplicates.php
```

Expected output:
```
1. Checking for duplicate StudentGameProgress records...
   Found 63 duplicate (student_id, game_id) combinations
```

### 3. Maintenance Mode (OPTIONAL)
```bash
php artisan down --message="Database maintenance in progress"
```

---

## MIGRATION 1: DEDUPLICATE AND ADD CONSTRAINTS

**File:** `database/migrations/2026_12_03_000001_fix_student_game_progress_duplicates.php`

### Strategy: Intelligent Deduplication

For each duplicate set, keep the "best" record by:
1. **Highest `current_level`** (most progress)
2. **Merge `level_scores`** arrays (keep best score per level)
3. **Latest `updated_at`** timestamp
4. **Delete inferior duplicates**

### SQL Logic

```sql
-- Step 1: Identify duplicates and rank them
WITH ranked_progress AS (
    SELECT 
        id,
        student_id,
        game_id,
        current_level,
        level_scores,
        updated_at,
        ROW_NUMBER() OVER (
            PARTITION BY student_id, game_id 
            ORDER BY current_level DESC, updated_at DESC
        ) as rank
    FROM student_game_progress
),

-- Step 2: Get the IDs to keep (rank = 1)
records_to_keep AS (
    SELECT id, student_id, game_id, level_scores
    FROM ranked_progress
    WHERE rank = 1
),

-- Step 3: Merge level_scores from duplicates
merged_scores AS (
    SELECT 
        rtk.id as keep_id,
        rtk.student_id,
        rtk.game_id,
        jsonb_object_agg(
            level_key,
            GREATEST(
                COALESCE((rtk.level_scores->level_key)::int, 0),
                COALESCE((dup.level_scores->level_key)::int, 0)
            )
        ) as merged_level_scores
    FROM records_to_keep rtk
    CROSS JOIN LATERAL jsonb_each_text(rtk.level_scores) as rtk_scores(level_key, score)
    LEFT JOIN student_game_progress dup 
        ON dup.student_id = rtk.student_id 
        AND dup.game_id = rtk.game_id
        AND dup.id != rtk.id
    GROUP BY rtk.id, rtk.student_id, rtk.game_id
)

-- Step 4: Update the keeper with merged scores
UPDATE student_game_progress sgp
SET level_scores = ms.merged_level_scores
FROM merged_scores ms
WHERE sgp.id = ms.keep_id;

-- Step 5: Delete duplicates (rank > 1)
DELETE FROM student_game_progress
WHERE id IN (
    SELECT id 
    FROM ranked_progress 
    WHERE rank > 1
);
```

### Laravel Migration Code

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Log start
        Log::info('Phase 1 Migration: Starting deduplication of student_game_progress');
        
        // Count duplicates before
        $beforeCount = DB::table('student_game_progress')->count();
        $duplicates = DB::select("
            SELECT student_id, game_id, COUNT(*) as count 
            FROM student_game_progress 
            GROUP BY student_id, game_id 
            HAVING COUNT(*) > 1
        ");
        $duplicateCount = count($duplicates);
        
        Log::info("Found {$duplicateCount} duplicate combinations, total records: {$beforeCount}");
        
        if ($duplicateCount > 0) {
            // Step 1: For each duplicate, merge level_scores and keep the best record
            foreach ($duplicates as $dup) {
                $records = DB::table('student_game_progress')
                    ->where('student_id', $dup->student_id)
                    ->where('game_id', $dup->game_id)
                    ->orderBy('current_level', 'desc')
                    ->orderBy('updated_at', 'desc')
                    ->get();
                
                // Keep the first (best) record
                $keeper = $records->first();
                
                // Merge level_scores from all duplicates
                $mergedScores = [];
                foreach ($records as $record) {
                    $scores = json_decode($record->level_scores ?? '[]', true);
                    if (is_array($scores)) {
                        foreach ($scores as $level => $score) {
                            // Keep the highest score for each level
                            if (!isset($mergedScores[$level]) || $score > $mergedScores[$level]) {
                                $mergedScores[$level] = $score;
                            }
                        }
                    }
                }
                
                // Update the keeper with merged scores
                DB::table('student_game_progress')
                    ->where('id', $keeper->id)
                    ->update([
                        'level_scores' => json_encode($mergedScores),
                        'updated_at' => now(),
                    ]);
                
                // Delete the duplicates
                DB::table('student_game_progress')
                    ->where('student_id', $dup->student_id)
                    ->where('game_id', $dup->game_id)
                    ->where('id', '!=', $keeper->id)
                    ->delete();
                
                Log::info("Merged {$dup->count} records for student {$dup->student_id}, game {$dup->game_id}");
            }
        }
        
        // Count after deduplication
        $afterCount = DB::table('student_game_progress')->count();
        $deleted = $beforeCount - $afterCount;
        
        Log::info("Deduplication complete. Deleted {$deleted} duplicate records. Remaining: {$afterCount}");
        
        // Step 2: Add unique constraint
        Schema::table('student_game_progress', function (Blueprint $table) {
            $table->unique(['student_id', 'game_id'], 'student_game_unique');
        });
        
        Log::info('Added unique constraint on (student_id, game_id)');
        
        // Step 3: Add performance indexes
        Schema::table('student_game_progress', function (Blueprint $table) {
            // These indexes will speed up common queries
            // Note: foreign key columns may already be indexed by Laravel
            if (!$this->indexExists('student_game_progress', 'student_game_progress_student_id_index')) {
                $table->index('student_id', 'idx_sgp_student');
            }
            if (!$this->indexExists('student_game_progress', 'student_game_progress_game_id_index')) {
                $table->index('game_id', 'idx_sgp_game');
            }
        });
        
        Log::info('Added performance indexes on student_id and game_id');
        
        // Verify no duplicates remain
        $remainingDuplicates = DB::select("
            SELECT COUNT(*) as count
            FROM (
                SELECT student_id, game_id, COUNT(*) as cnt 
                FROM student_game_progress 
                GROUP BY student_id, game_id 
                HAVING COUNT(*) > 1
            ) sub
        ");
        
        $finalDuplicateCount = $remainingDuplicates[0]->count ?? 0;
        
        if ($finalDuplicateCount > 0) {
            Log::error("WARNING: {$finalDuplicateCount} duplicates still exist after migration!");
            throw new \Exception("Deduplication failed - {$finalDuplicateCount} duplicates remain");
        }
        
        Log::info('Phase 1 Migration: Successfully completed with 0 duplicates remaining');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // WARNING: This will NOT restore deleted duplicate records
        // Only removes constraints and indexes
        
        Schema::table('student_game_progress', function (Blueprint $table) {
            $table->dropUnique('student_game_unique');
            
            if ($this->indexExists('student_game_progress', 'idx_sgp_student')) {
                $table->dropIndex('idx_sgp_student');
            }
            if ($this->indexExists('student_game_progress', 'idx_sgp_game')) {
                $table->dropIndex('idx_sgp_game');
            }
        });
        
        Log::warning('Phase 1 Migration: Rolled back (constraints and indexes removed)');
        Log::warning('NOTE: Deleted duplicate records were NOT restored');
    }
    
    /**
     * Check if an index exists on a table.
     */
    private function indexExists(string $table, string $index): bool
    {
        $indexes = DB::select("
            SELECT indexname 
            FROM pg_indexes 
            WHERE tablename = ? AND indexname = ?
        ", [$table, $index]);
        
        return count($indexes) > 0;
    }
};
```

### Expected Results

**Before:**
```
Total records: ~630
Duplicate combinations: 63
Unique (student_id, game_id): 567
```

**After:**
```
Total records: 567 (63 deleted)
Duplicate combinations: 0
Unique constraint: EXISTS
Indexes: student_id, game_id, (student_id, game_id)
```

---

## MIGRATION 2: FIX TIMEZONE CONFIGURATION

**File:** Manual configuration change (not a database migration)

### Changes Required

#### 1. Update `config/app.php`

**Current:**
```php
'timezone' => 'UTC',
```

**New:**
```php
'timezone' => 'Asia/Manila', // Philippines Time (UTC+8)
```

#### 2. Update `.env` (if timezone specified)

**Check for:**
```
APP_TIMEZONE=UTC
```

**Change to:**
```
APP_TIMEZONE=Asia/Manila
```

#### 3. Clear Configuration Cache

```bash
php artisan config:clear
php artisan cache:clear
```

#### 4. Verify Timezone Change

Create test script: `test_timezone.php`
```php
<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "App Timezone: " . config('app.timezone') . "\n";
echo "Current Time: " . now()->toDateTimeString() . "\n";
echo "Timezone Object: " . now()->timezone->getName() . "\n";
echo "Offset from UTC: " . now()->offsetHours . " hours\n";

// Test streak calculation
$today = \Carbon\Carbon::today();
echo "\nToday's date (00:00:00): " . $today->toDateTimeString() . "\n";
echo "Tomorrow starts at: " . $today->copy()->addDay()->toDateTimeString() . "\n";
```

Run:
```bash
php test_timezone.php
```

Expected output:
```
App Timezone: Asia/Manila
Current Time: 2026-12-03 16:30:00  (or current Philippines time)
Timezone Object: Asia/Manila
Offset from UTC: 8 hours

Today's date (00:00:00): 2026-12-03 00:00:00
Tomorrow starts at: 2026-12-04 00:00:00
```

### Impact on Existing Data

**student_analytics table:**
- `date` column is DATE type (no timezone component) ✅ Safe
- Existing dates remain valid

**student_daily_activity table:**
- `activity_date` is DATE type ✅ Safe

**Timestamps (created_at, updated_at):**
- Stored as TIMESTAMP in database (UTC)
- Laravel automatically converts to app timezone
- No data migration needed ✅

**Potential Issue: Streak Calculations**

If students played "today" at 11:00 PM UTC (7:00 AM Manila time), and timezone changes, the calculation might see it as "yesterday" in Manila time.

**Solution:** This is acceptable because:
1. It's a one-time transition
2. Future calculations will be accurate
3. At most, students might see streak reduced by 1 day temporarily
4. Next play session will recalculate correctly

---

## MIGRATION 3: VERIFY STUDENT_ANALYTICS CONSTRAINT

**File:** No migration needed - already correct!

**Verification:**
```sql
SELECT 
    conname,
    pg_get_constraintdef(oid) as definition
FROM pg_constraint 
WHERE conrelid = 'student_analytics'::regclass
    AND contype = 'u';
```

Expected:
```
UNIQUE (student_id, date)
```

**Result:** ✅ Already has correct composite unique constraint (verified in Phase 0)

---

## POST-MIGRATION VERIFICATION

### 1. Run Inspection Script

```bash
php check_duplicates.php
```

**Expected Output:**
```
=== PHASE 0: DATA INTEGRITY INSPECTION ===

1. Checking for duplicate StudentGameProgress records...
   Found 0 duplicate (student_id, game_id) combinations ✅

3. Checking database constraints...
   student_game_progress constraints:
   - PRIMARY KEY: id
   - UNIQUE: student_id, game_id ✅

4. Checking timezone configuration...
   App timezone: Asia/Manila ✅
   Database timezone: UTC (this is OK, Laravel converts)

8. Checking indexes for performance...
   student_game_progress indexes:
   - student_game_progress_pkey: id
   - student_game_unique: student_id, game_id
   - idx_sgp_student: student_id
   - idx_sgp_game: game_id

=== INSPECTION COMPLETE ===
```

### 2. Manual Database Check

```sql
-- Count total records (should be ~567)
SELECT COUNT(*) FROM student_game_progress;

-- Verify no duplicates
SELECT student_id, game_id, COUNT(*) 
FROM student_game_progress 
GROUP BY student_id, game_id 
HAVING COUNT(*) > 1;
-- Should return 0 rows

-- Check constraint exists
SELECT conname, contype 
FROM pg_constraint 
WHERE conrelid = 'student_game_progress'::regclass 
    AND contype = 'u';
-- Should show: student_game_unique

-- Check indexes exist
SELECT indexname 
FROM pg_indexes 
WHERE tablename = 'student_game_progress';
-- Should show: pkey, student_game_unique, idx_sgp_student, idx_sgp_game
```

### 3. Test Application Functions

#### A. Test Student Game Play
```bash
# Login as a test student
# Play a game, complete a level
# Verify only 1 record exists in student_game_progress
```

#### B. Test Teacher Dashboard
```bash
# Login as teacher
# Check student progress displays correctly
# Export data - verify no duplicate rows
```

#### C. Test Streak Calculation
```bash
# Check a student's dashboard
# Verify streak count is reasonable
# Complete icebreaker - verify streak increments correctly
```

### 4. Check Laravel Logs

```bash
tail -f storage/logs/laravel.log
```

Look for:
```
Phase 1 Migration: Successfully completed with 0 duplicates remaining
```

---

## ROLLBACK PLAN

### If Migration Fails

**Option 1: Automatic Rollback**
```bash
php artisan migrate:rollback --step=1
```

**Result:**
- Unique constraint removed
- Indexes removed
- ⚠️ **Deleted duplicates NOT restored** (use backup)

**Option 2: Restore from Backup**
```bash
# Stop application
php artisan down

# Restore database
psql -U your_username -d eduplay_db < backup_phase1_YYYYMMDD_HHMMSS.sql

# Or use Supabase dashboard: Database > Backups > Restore

# Restart application
php artisan up
```

### If Timezone Causes Issues

**Revert Config:**
```php
// config/app.php
'timezone' => 'UTC',
```

```bash
php artisan config:clear
```

---

## EXECUTION STEPS

### Step-by-Step Guide

**1. Pre-flight Checks** (5 minutes)
```bash
# Backup database
php artisan db:backup  # or manual backup

# Verify current state
php check_duplicates.php

# Optional: Enable maintenance mode
php artisan down
```

**2. Run Migration** (5 minutes)
```bash
# Execute migration
php artisan migrate

# Monitor logs
tail -f storage/logs/laravel.log
```

**3. Update Timezone** (2 minutes)
```bash
# Edit config/app.php
# Change timezone to Asia/Manila

# Clear caches
php artisan config:clear
php artisan cache:clear

# Verify
php test_timezone.php
```

**4. Verification** (3 minutes)
```bash
# Run inspection
php check_duplicates.php

# Test application
# - Login as student
# - Play a game
# - Check dashboard
# - Login as teacher
# - Check export

# Bring site back up
php artisan up
```

---

## RISKS AND MITIGATIONS

| Risk | Probability | Impact | Mitigation |
|------|-------------|--------|------------|
| Data loss during deduplication | Low | High | Database backup before migration |
| Migration fails mid-process | Low | Medium | Transaction wrapping, automatic rollback |
| Performance degradation | Very Low | Low | Indexes improve performance, not degrade |
| Timezone breaks streak logic | Low | Low | Test before production, easy to revert |
| Unique constraint blocks future inserts | Very Low | Medium | firstOrCreate() will work correctly |
| Students lose progress | Very Low | High | Merge strategy keeps highest level + all scores |

---

## SUCCESS CRITERIA

✅ **Migration Successful When:**
1. 0 duplicate (student_id, game_id) combinations exist
2. Unique constraint `student_game_unique` exists and enforced
3. Indexes `idx_sgp_student` and `idx_sgp_game` exist
4. App timezone is `Asia/Manila`
5. Total records reduced from ~630 to ~567
6. No Laravel errors in logs
7. Student game play works correctly
8. Teacher export contains no duplicate rows
9. Streak calculations use correct timezone
10. All tests pass (if applicable)

---

## TIMELINE

**Recommended Execution Window:**
- **Best Time:** Outside school hours (after 8 PM Manila time)
- **Avoid:** School hours (8 AM - 5 PM) or exam weeks
- **Duration:** 15 minutes total
- **Downtime:** 0 minutes (or optional 15 min maintenance mode)

---

## APPROVAL REQUIRED

Before executing this plan, please confirm:

- [ ] Database backup strategy approved
- [ ] Deduplication logic reviewed and approved
- [ ] Timezone change approved for Philippines deployment
- [ ] Execution window scheduled
- [ ] Rollback plan understood and acceptable
- [ ] Success criteria agreed upon

**Once approved, I will:**
1. Create the migration file
2. Create test scripts
3. Execute with real-time monitoring
4. Verify all success criteria
5. Report results

---

**Next Step:** Awaiting your approval to proceed with execution.
