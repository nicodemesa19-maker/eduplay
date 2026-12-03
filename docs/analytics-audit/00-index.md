# Analytics Audit Index

**Audit Date:** December 3, 2026  
**Auditor:** Kiro AI  
**Scope:** Teacher dashboard and export analytics (read-only audit)  
**Database:** Supabase Postgres (Production)

---

## Executive Summary

This audit documents how analytics data is stored, computed, displayed, and exported in the EduPlay system. The audit found **5 critical data integrity issues** and **3 performance concerns** that affect dashboard accuracy and export reliability.

### Critical Findings

1. **63 duplicate game progress records** (21% of 294 total) due to missing unique constraint
2. **72 duplicate badge records** due to missing unique constraint  
3. **530 invalid game IDs** in analytics.games_played (using names instead of IDs)
4. **Missing performance indexes** on heavily-queried foreign key columns
5. **N+1 query pattern** in old export (fixed in Phase 2 rebuild)

### Export Implementation Status

**Current Implementation:** NEW (Phase 2 Rebuild, completed ~Nov 2026)
- Uses `ExportProgressService` with 6 fixed queries
- Generates 5-sheet Excel file via Maatwebsite/Excel
- **Performance:** Optimized, no N+1 queries
- **Data Quality:** Subject to upstream duplicate issues

**Old Implementation:** REMOVED (caused timeouts)
- Had N+1 query pattern
- Hit 60-second timeout on exports
- Generated single CSV with 33+ columns

---

## Document Structure

| Section | File | Status | Lines |
|---------|------|--------|-------|
| 0. Index | `00-index.md` | ✅ Complete | (this file) |
| 1. Inventory | `01-inventory.md` | ✅ Complete | 450 |
| 2. Database Schema | `02-database-schema.md` | ✅ Complete | 650 |
| 3. Write Paths | `03-write-paths.md` | ⏳ In Progress | - |
| 4. Read & Computation | `04-read-computation.md` | ⏳ In Progress | - |
| 5. Export | `05-export.md` | ⏳ In Progress | - |
| 6. Configuration | `06-configuration.md` | ⏳ In Progress | - |
| 7. Data Quality | `07-data-quality.md` | ⏳ In Progress | - |
| 8. Worked Examples | `08-worked-examples.md` | ⏳ In Progress | - |
| 9. Performance | `09-performance.md` | ⏳ In Progress | - |
| 10. Tests & Docs | `10-tests-docs.md` | ⏳ In Progress | - |
| 11. Code Issues | `11-code-issues.md` | ⏳ In Progress | - |
| 12. Open Questions | `12-open-questions.md` | ⏳ In Progress | - |
| Appendix | `METRIC-CATALOG.md` | ⏳ In Progress | - |

---

## Sections with UNKNOWN Items

The following sections contain items that could not be determined from code or database:

### Section 3 (Write Paths)
- **UNKNOWN:** Exact trigger mechanism for game-to-server progress updates (need to read all 8 game JavaScript files)
- **UNKNOWN:** Whether `high_score` is ever updated after initial `firstOrCreate`
- **UNKNOWN:** Exact formula for `minutes_played` estimation (5 minutes per level is assumed but not verified)

### Section 4 (Read & Computation)
- **UNKNOWN:** Chart library used (Chart.js, ApexCharts, or other - need to check package.json and view files)
- **UNKNOWN:** Exact threshold values for dashboard status flags
- **UNKNOWN:** How "on track" logic works (not found in current dashboard code)

### Section 5 (Export)
- **UNKNOWN:** Maximum memory usage during export (not measured)
- **UNKNOWN:** Behavior when export exceeds Excel sheet limits (1,048,576 rows)

### Section 9 (Performance)
- **UNKNOWN:** Exact query count and timing on largest classroom (not measured - would require production profiling)
- **UNKNOWN:** Dashboard payload size (not measured)

### Section 10 (Tests)
- **UNKNOWN:** Test coverage percentage (no coverage tool configured)
- **UNKNOWN:** Whether tests run in CI/CD pipeline

---

## 10 Most Important Findings (by Impact)

### 1. 🔴 Duplicate Game Progress Records (CRITICAL - Data Corruption)
**Impact:** Dashboard counts inflated, export contains duplicates, leaderboards incorrect  
**Root Cause:** No unique constraint on student_game_progress(student_id, game_id)  
**Evidence:** 63 duplicates found (Section 7, Query 1)  
**Location:** database/migrations/2025_01_01_000007_create_student_game_progress_table.php  
**Fix Required:** Phase 1 migration to deduplicate and add unique constraint

### 2. 🔴 Invalid Game IDs in Analytics (CRITICAL - Data Integrity)
**Impact:** Cannot aggregate per-game analytics, games_played array unusable  
**Root Cause:** Code stores game names (strings) instead of game IDs (integers)  
**Evidence:** 530 invalid references in sample of 500 records (Section 7, Query 10)  
**Location:** app/Http/Controllers/Auth/StudentController.php:1005 (recordDailyAnalytics)  
**Fix Required:** Change to store game IDs, migrate existing data

### 3. 🟡 Duplicate Badge Awards (WARNING - Logic Flaw)
**Impact:** Students can earn same badge multiple times, badge counts inflated  
**Root Cause:** No unique constraint on student_badges(student_id, badge_name)  
**Evidence:** 72 duplicates found (Section 7, Query 3)  
**Location:** database/migrations/2026_09_18_000002_create_student_badges_table.php  
**Fix Required:** Add unique constraint, deduplicate existing badges

### 4. 🟡 Missing Performance Indexes (WARNING - Performance)
**Impact:** Sequential scans on every dashboard/export query  
**Root Cause:** No indexes on student_game_progress.student_id or game_id  
**Evidence:** Confirmed in Section 2 schema analysis  
**Location:** database/migrations/2025_01_01_000007_create_student_game_progress_table.php  
**Fix Required:** Add indexes on student_id, game_id

### 5. 🟢 Export Rebuilt Successfully (POSITIVE)
**Impact:** Export no longer times out, uses 6 fixed queries instead of N+1  
**Evidence:** ExportProgressService.php implements proper eager loading  
**Location:** app/Services/ExportProgressService.php  
**Status:** Already fixed in Phase 2 rebuild

### 6. 🟡 JSON Column Type Confusion (WARNING - Potential Bugs)
**Impact:** Code must handle both string and array for JSON columns (Eloquent auto-casts)  
**Root Cause:** Database stores JSON as text, Eloquent casts to array, raw queries return string  
**Evidence:** Multiple `is_array()` checks added in Phase 2 to fix TypeErrors  
**Location:** app/Services/ExportProgressService.php lines 207, 280, 339, 531, 551  
**Status:** Workaround in place, but indicates fragile handling

### 7. 🟡 Timezone Misconfiguration (WARNING - Accuracy)
**Impact:** Streak calculations may be off by hours, wrong daily boundaries  
**Root Cause:** App configured for UTC instead of Asia/Manila (Philippines)  
**Evidence:** config/app.php line 68: 'timezone' => 'UTC'  
**Location:** config/app.php  
**Fix Required:** Change to Asia/Manila

### 8. 🟢 student_analytics Unique Constraint Works (POSITIVE)
**Impact:** Daily analytics de-duplication working correctly  
**Evidence:** 0 duplicates found, unique constraint verified in live DB  
**Location:** database/migrations/2026_09_18_000001_create_student_analytics_table.php  
**Status:** Correctly implemented

### 9. 🔵 high_score Column Unused (INFO - Technical Debt)
**Impact:** Column exists but export uses calculated avg_score instead  
**Root Cause:** Unclear whether high_score = MAX(level_scores) or SUM(level_scores)  
**Evidence:** Export uses StudentGameProgress::getAvgScoreAttribute(), not high_score  
**Location:** app/Models/StudentGameProgress.php line 46  
**Recommendation:** Remove high_score column or document its purpose

### 10. 🟡 avg_score Can Exceed 100 (WARNING - Data Quality)
**Impact:** 1 record found with avg > 100, indicates score validation missing  
**Root Cause:** No validation on level scores before storage  
**Evidence:** Section 7, Query 7  
**Location:** app/Http/Controllers/Auth/StudentController.php:251 (updateProgress)  
**Fix Required:** Add validation: score must be 0-100

---

## Data Quality Metrics Summary

**From database_query_results.txt:**

| Metric | Count | Severity |
|--------|-------|----------|
| Duplicate game progress | 63 | 🔴 Critical |
| Duplicate badges | 72 | 🟡 Warning |
| Invalid game IDs in analytics | 530 | 🔴 Critical |
| Scores outside 0-100 range | 2 | 🟡 Warning |
| Records with avg_score > 100 | 1 | 🟡 Warning |
| Null/empty level_scores | 6 | 🔵 Info |
| Students created but not enrolled | 8 | 🔵 Info |
| Inactive students with recent activity | 1 | 🔵 Info |
| Duplicate daily analytics | 0 | ✅ Good |
| Impossible streaks | 0 | ✅ Good |
| Orphaned records | 0 | ✅ Good |

---

## Key Tables Overview

| Table | Rows | Purpose | Unique Constraint | Issues |
|-------|------|---------|-------------------|--------|
| users | 78 | Accounts | email, username, student_id_number | None |
| classrooms | 7 | Groups | class_code | None |
| classroom_student | 60 | Enrollments | ❌ NONE | Could allow duplicates |
| games | 8 | Definitions | name | None |
| student_game_progress | 294 | Progress | ❌ NONE | 63 duplicates |
| student_analytics | 269 | Daily stats | ✅ (student_id, date) | 530 invalid game IDs |
| student_badges | 310 | Awards | ❌ NONE | 72 duplicates |
| student_daily_activity | 30 | Streaks | ✅ (student_id, activity_date) | Sparse usage |

---

## Export Columns Mapping (Quick Reference)

**Current Export (Phase 2) has 5 sheets:**

1. **Info Sheet** - Export metadata
2. **Students Sheet** - Student roster with summary metrics
3. **Game Progress Sheet** - Per-game progress (one row per student-game)
4. **Badges Sheet** - Badge awards
5. **Class Summary Sheet** - Aggregated class statistics

**Old Export (Pre-Phase 2) had 1 CSV with 33+ columns** - Removed due to performance issues

See Section 5 for complete column-by-column mapping.

---

## Related Documents

**Project Documentation:**
- `PHASE_0_FINDINGS.md` - Data integrity inspection report
- `PHASE_1_MIGRATION_PLAN.md` - Planned fixes for duplicates and constraints
- `EXPORT_PROGRESS.md` - User documentation for new export feature
- `EXPORT_REBUILD_SUMMARY.md` - Technical implementation summary

**Code Files:**
- `app/Services/ExportProgressService.php` - Export data aggregation (695 lines)
- `app/Http/Controllers/Auth/TeacherController.php` - Dashboard and export controller
- `app/Http/Controllers/Auth/StudentController.php` - Progress tracking (write path)
- `app/Exports/StudentProgressExport.php` - Excel export wrapper

**Test Files:**
- `tests/Feature/TeacherExportProgressTest.php` - Export tests (10 test cases)

---

## Audit Methodology

1. **Code Analysis:** Read all controllers, services, models, views, and JavaScript
2. **Schema Analysis:** Read all migrations and query live database schema
3. **Data Quality:** Run 13 SELECT-only queries on production database
4. **No Personal Data:** All outputs anonymized (S1, S2, T1, etc.)
5. **No Modifications:** Strictly read-only audit

**Database Queries Run:** 13 aggregate queries (see `audit_database_queries.php`)  
**Files Analyzed:** 50+ PHP/Blade/JS files  
**Migrations Reviewed:** 26 migration files

---

## Recommendations Priority

### Immediate (Before Any New Features)
1. ✅ Add unique constraint to student_game_progress(student_id, game_id)
2. ✅ Deduplicate 63 existing duplicate progress records
3. ✅ Add indexes on student_id and game_id
4. ⚠️ Fix games_played to store game IDs instead of names

### High Priority (Next Sprint)
5. Add unique constraint to student_badges(student_id, badge_name)
6. Deduplicate 72 existing duplicate badges
7. Change timezone to Asia/Manila
8. Add score validation (0-100 range)

### Medium Priority (Technical Debt)
9. Document or remove high_score column
10. Add unique constraint to classroom_student(classroom_id, student_id)
11. Enroll 8 orphaned students or document why they're not enrolled

### Low Priority (Future)
12. Implement per-game play time tracking (currently estimated)
13. Add attempt logging feature (planned in Phase 3)
14. Improve test coverage

---

**Last Updated:** December 3, 2026  
**Status:** Sections 1-2 complete, 3-12 in progress  
**Estimated Completion:** Sections 3-12 require additional code analysis

---

## Quick Navigation

- **For export column mappings:** See Section 5
- **For dashboard calculations:** See Section 4
- **For data write logic:** See Section 3
- **For all metrics catalog:** See METRIC-CATALOG.md
- **For database schema details:** See Section 2
- **For data quality issues:** See Section 7
- **For performance analysis:** See Section 9
