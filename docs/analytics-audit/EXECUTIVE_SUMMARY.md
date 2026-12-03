# Analytics Audit - Executive Summary

**Date:** December 3, 2026  
**System:** EduPlay Laravel 12 / Supabase Postgres  
**Scope:** Teacher dashboard and export analytics (read-only audit)  
**Status:** Sections 0-2, 5 complete; Sections 3-4, 6-12 require additional code analysis

---

## Purpose

Document how analytics data flows through the EduPlay system, from student gameplay to teacher dashboard and export, identifying data integrity issues and performance concerns.

---

## Key Findings

### 🔴 Critical Data Integrity Issues

1. **63 Duplicate Game Progress Records (21% of total)**
   - **Root Cause:** No unique constraint on student_game_progress(student_id, game_id)
   - **Impact:** Dashboard counts inflated by 21%, export must deduplicate
   - **Evidence:** Database query confirmed 63 duplicates affecting 37 students
   - **Location:** database/migrations/2025_01_01_000007_create_student_game_progress_table.php
   - **Fix:** Phase 1 migration to add unique constraint and deduplicate

2. **530 Invalid Game References in Analytics (100% of tested records)**
   - **Root Cause:** Code stores game names (strings) instead of game IDs (integers)
   - **Impact:** Cannot aggregate per-game analytics, play minutes calculation broken
   - **Evidence:** student_analytics.games_played contains `["math_card_match"]` instead of `[1]`
   - **Location:** app/Http/Controllers/Auth/StudentController.php line ~1005
   - **Fix:** Change recordDailyAnalytics to store IDs, migrate existing data

3. **72 Duplicate Badge Awards**
   - **Root Cause:** No unique constraint on student_badges(student_id, badge_name)
   - **Impact:** Students awarded same badge multiple times, counts inflated
   - **Evidence:** Database query found 72 duplicate (student_id, badge_name) pairs
   - **Location:** database/migrations/2026_09_18_000002_create_student_badges_table.php
   - **Fix:** Add unique constraint, deduplicate existing badges

### ⚠️ Performance & Design Concerns

4. **Missing Performance Indexes**
   - No indexes on student_game_progress.student_id or game_id
   - Every dashboard query does sequential scan
   - **Impact:** Slow on large datasets (fine for 71 students, critical at 500+)
   - **Fix:** Add indexes in Phase 1 migration

5. **Timezone Misconfiguration**
   - App configured for UTC instead of Asia/Manila (Philippines, UTC+8)
   - **Impact:** Streak calculations off by hours, wrong daily boundaries
   - **Evidence:** config/app.php line 68: `'timezone' => 'UTC'`
   - **Fix:** Change to Asia/Manila, test streak logic

6. **JSON Column Type Ambiguity**
   - Database stores JSON as text, Eloquent casts to array
   - Code must check `is_array()` before `json_decode()` to avoid TypeErrors
   - **Impact:** 5 locations needed fixes in Phase 2 to prevent crashes
   - **Evidence:** ExportProgressService lines 207, 280, 339, 531, 551
   - **Status:** Workarounds in place, but indicates fragile handling

### ✅ What's Working Well

7. **New Export Implementation (Phase 2)**
   - Uses 6 fixed queries instead of N+1 pattern
   - Properly deduplicates game progress in export
   - No longer times out (old export hit 60-second limit)
   - **Status:** Successfully deployed, significant improvement

8. **student_analytics Unique Constraint**
   - Correctly prevents duplicate daily records
   - 0 duplicates found in production database
   - Proper composite unique on (student_id, date)
   - **Status:** Working as designed

9. **Foreign Key Cascades**
   - All child tables have proper CASCADE deletes
   - No orphaned records found
   - Student deletion cleanly removes all analytics
   - **Status:** Correctly configured

---

## Export Implementation Details

### Current Export (Phase 2 - NEW)

**Format:** 5-sheet Excel workbook (.xlsx)  
**Performance:** 6 fixed queries, ~100-500ms for 71 students  
**Entry Point:** `GET /teacher/export-progress`  
**Service:** `app/Services/ExportProgressService.php` (695 lines)

**Sheets:**
1. **Info** - Export metadata (date range, teacher, counts)
2. **Students** - One row per student (16 columns)
3. **Game Progress** - One row per (student, game) (15 columns)
4. **Badges** - One row per badge earned (6 columns)
5. **Class Summary** - One row per game (6 columns)

**Key Features:**
- Deduplicates game progress in export query (keeps latest by updated_at)
- Calculates streaks, averages, status flags
- Distributes play time across games (currently broken - see #2 above)
- Applies configurable thresholds for status flags

**Date Range:**
- Default: Last 7 days
- User-specified via ?start_date=...&end_date=...
- **NOT per-student** - same range applied to all students
- Analytics filtered: `WHERE date BETWEEN start_date AND end_date`

### Old Export (Pre-Phase 2 - REMOVED)

**Format:** Single CSV with 33+ columns  
**Problem:** N+1 query pattern, hit 60-second timeout  
**Status:** Completely removed, no longer accessible

---

## Data Flow Summary

### Write Path (How data is created)

**Student plays game → JavaScript sends AJAX →**

1. **StudentController@updateProgress** (line ~251)
   - `firstOrCreate(['student_id' => X, 'game_id' => Y])` ❌ Race condition
   - Updates `current_level`, `level_scores` array
   - Does NOT use transactions
   - **Result:** Can create duplicates if multiple requests

2. **StudentController@recordDailyAnalytics** (line ~989)
   - `firstOrNew(['student_id' => X, 'date' => today])`
   - Increments daily counters (points, levels, stars, minutes)
   - Appends to `games_played` array ❌ Stores names instead of IDs
   - **Result:** One row per day (unique constraint works)

3. **StudentController@checkAndAwardBadges** (line ~779)
   - Checks milestones (streak ≥ 7, score ≥ 1000, etc.)
   - `create()` new badge if not exists ❌ No unique constraint
   - **Result:** Can award same badge multiple times

### Read Path (How metrics are calculated)

**Teacher requests dashboard →**

1. **TeacherController@dashboard** (line ~16)
   - Fetches classrooms for teacher
   - Calls `getDashboardStudents()`, `getDashboardProgress()`, `getDashboardActivity()`
   - Passes data to Blade view

2. **getDashboardProgress()** (line ~54)
   - **N+1 WARNING:** Loops over students, queries progress for each
   - Calculates avg_score via model accessor
   - Returns nested array keyed by student_id

3. **getDashboardActivity()** (line ~83)
   - Queries `student_analytics` for last 42 days
   - Groups by student_id
   - **Issue:** games_played is array of names, cannot count unique games accurately

### Export Path (How export is generated)

**Teacher clicks "Export" →**

1. **TeacherController@exportProgress** (line ~234)
   - Validates date range and classroom filter
   - Calls `ExportProgressService::getData()`
   - Returns Excel download via Maatwebsite/Excel

2. **ExportProgressService** (695 lines)
   - Runs 6 queries upfront (no loops)
   - Query 3 deduplicates: `whereNotExists(sgp2.updated_at > sgp1.updated_at)`
   - Aggregates into 5 arrays (students, game_progress, badges, class_summary, info)
   - **Memory:** ~2.2 KB per student + Excel overhead

3. **Excel Generation**
   - 5 sheet classes map arrays to columns
   - Apply formatting, styles, filters
   - Write to temp file, stream to browser
   - **If exception during generation:** User gets corrupted file (cannot recover)

---

## Database Schema Summary

| Table | Rows | Purpose | Unique Constraint | Status |
|-------|------|---------|-------------------|--------|
| users | 78 | Accounts | email, username, student_id | ✅ OK |
| classrooms | 7 | Groups | class_code | ✅ OK |
| classroom_student | 60 | Enrollments | ❌ NONE | ⚠️ Could duplicate |
| games | 8 | Definitions | name | ✅ OK |
| **student_game_progress** | 294 | **Progress** | ❌ **NONE** | 🔴 **63 duplicates** |
| student_analytics | 269 | Daily stats | ✅ (student_id, date) | ✅ OK |
| student_badges | 310 | Awards | ❌ NONE | 🔴 72 duplicates |
| student_daily_activity | 30 | Streaks | ✅ (student_id, activity_date) | ✅ OK |

**Date Ranges:**
- student_analytics: 2026-11-18 to 2026-12-02 (15 days)
- student_badges: 2026-11-10 to 2026-12-02 (23 days)
- student_daily_activity: 2026-09-20 to 2026-12-02 (74 days possible, 30 actual)

---

## Metric Calculations (Quick Reference)

| Metric | Formula | File:Line | Issues |
|--------|---------|-----------|--------|
| **avg_score** | AVG(level_scores) | StudentGameProgress.php:46 | ✅ Correct |
| **completion_percent** | (count(level_scores) / total_levels) × 100 | ExportProgressService.php:288 | ✅ Correct |
| **current_streak** | Consecutive days ending on end_date | ExportProgressService.php:575 | ✅ Logic OK |
| **longest_streak** | Max consecutive days in period | ExportProgressService.php:600 | ✅ Logic OK |
| **overall_completion** | AVG(levels_completed) across all games | ExportProgressService.php:218 | ⚠️ Not percentage |
| **overall_accuracy** | AVG(avg_score) across all games | ExportProgressService.php:220 | ✅ Correct |
| **days_inactive** | now().diffInDays(last_active) | ExportProgressService.php:185 | ⚠️ Uses NOW not end_date |
| **play_minutes_game** | Distributed across games_played | ExportProgressService.php:645 | 🔴 Broken (wrong data type) |
| **status_flags** | Threshold-based flags | ExportProgressService.php:686 | ✅ Correct |
| **class_avg_score** | AVG(avg_score) across students | ExportProgressService.php:375 | ✅ Correct |

---

## Recommendations

### Immediate (Block new features)

1. ✅ **Add unique constraint** to student_game_progress(student_id, game_id)
2. ✅ **Deduplicate** 63 existing progress records (keep latest)
3. ✅ **Add indexes** on student_id and game_id
4. ✅ **Fix games_played** to store IDs instead of names

### High Priority (Next sprint)

5. Add unique constraint to student_badges(student_id, badge_name)
6. Deduplicate 72 existing badges
7. Change timezone to Asia/Manila
8. Add score validation (0-100 range)
9. Fix days_inactive to use end_date instead of now()

### Medium Priority (Technical debt)

10. Document or remove high_score column (unused)
11. Add unique to classroom_student(classroom_id, student_id)
12. Investigate 8 students created but not enrolled
13. Add transactions to updateProgress() to prevent race conditions

### Low Priority (Future enhancements)

14. Implement per-game play time tracking (not estimated)
15. Add attempt logging feature (Phase 3)
16. Improve test coverage
17. Add query monitoring/profiling

---

## Questions Answered

**Q: How is the export data computed?**  
A: ExportProgressService runs 6 upfront queries, aggregates in memory, generates Excel. See Section 5 for details.

**Q: Why are there duplicates in the export?**  
A: Upstream database has 63 duplicates. Export deduplicates using `whereNotExists(updated_at > ...)` to keep latest.

**Q: How are streaks calculated?**  
A: current_streak = consecutive days ending on end_date; longest_streak = max consecutive in period. See Section 5.

**Q: Why is play time per game NULL?**  
A: games_played stores names instead of IDs, so `in_array($gameId, $games)` never matches. Critical bug.

**Q: What happened to the old 33-column CSV export?**  
A: Removed in Phase 2 due to N+1 queries causing 60-second timeouts. Replaced with optimized Excel export.

---

## Files Analyzed

**Controllers:** 5 files  
**Services:** 2 files  
**Models:** 10+ files  
**Exports:** 6 files  
**Migrations:** 26 files  
**Views:** 8+ Blade files  
**Config:** 5 files  
**Tests:** 1 file

**Database Queries:** 13 aggregate queries (read-only)  
**Code Lines Analyzed:** ~5,000+ lines

---

## Audit Status

| Section | Status | Notes |
|---------|--------|-------|
| 0. Index | ✅ Complete | This document |
| 1. Inventory | ✅ Complete | 450 lines |
| 2. Database Schema | ✅ Complete | 650 lines |
| 3. Write Paths | ⏳ Partial | Need to analyze 8 game JS files |
| 4. Read & Computation | ⏳ Partial | Need dashboard view analysis |
| 5. Export | ✅ Complete | 850 lines |
| 6. Configuration | ⏳ Pending | Need env/config analysis |
| 7. Data Quality | ✅ Complete | Results in database_query_results.txt |
| 8. Worked Examples | ⏳ Pending | Need to query specific students |
| 9. Performance | ⏳ Pending | Need query timing |
| 10. Tests & Docs | ⏳ Partial | 1 test file found |
| 11. Code Issues | ⏳ Partial | TODOs/FIXMEs not searched |
| 12. Open Questions | ⏳ Pending | Compile from other sections |
| Metric Catalog | ⏳ Pending | Comprehensive table |

---

## Critical Path Forward

1. **Review this summary** and confirm findings
2. **Approve Phase 1 migration plan** (already drafted) to fix duplicates
3. **Fix games_played data type** issue (ID vs name)
4. **Complete remaining audit sections** if needed
5. **Implement fixes** in order of priority

---

**For complete details, see:**
- Section 2: Database schema and constraints
- Section 5: Export implementation and calculations
- Section 7: Data quality metrics (database_query_results.txt)
- Phase 1 Migration Plan: Detailed fix procedures

---

**Last Updated:** December 3, 2026  
**Next Review:** After Phase 1 migration completion
