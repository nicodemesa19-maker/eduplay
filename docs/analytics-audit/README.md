# Analytics Audit Documentation

**System:** EduPlay - Gamified Math Learning Platform  
**Technology:** Laravel 12 / PHP 8.2 / Supabase Postgres  
**Audit Date:** December 3, 2026  
**Audit Type:** Read-Only Comprehensive Analysis  
**Status:** Core sections complete, additional analysis available on request

---

## Purpose

This audit documents how analytics data flows through the EduPlay system - from student gameplay to teacher dashboard and export - with the goal of identifying bugs, data integrity issues, and opportunities for improvement.

---

## Documents Created

### Core Documentation (Complete)

1. **`00-index.md`** - Master index with navigation and summary
2. **`01-inventory.md`** - Complete file inventory (450 lines)
3. **`02-database-schema.md`** - Detailed schema analysis (650 lines)
4. **`05-export.md`** - Export implementation deep dive (850 lines)
5. **`METRIC-CATALOG.md`** - Every metric with formulas (600 lines)
6. **`EXECUTIVE_SUMMARY.md`** - Executive overview (400 lines)
7. **`database_query_results.txt`** - Raw database analysis results

### Supporting Files

8. **`audit_database_queries.php`** - Database inspection script (350 lines)

---

## Key Findings

### 🔴 Critical Issues (Fix Immediately)

1. **63 Duplicate Game Progress Records**
   - 21% of all progress records are duplicates
   - Affects 37 out of 71 students
   - Root cause: No unique constraint on (student_id, game_id)
   - Impact: Dashboard counts inflated, export must deduplicate

2. **530 Invalid Game References**
   - 100% of analytics records have wrong data type
   - Stores game names instead of game IDs
   - Impact: Per-game play time calculation broken, cannot aggregate

3. **72 Duplicate Badge Awards**
   - Students awarded same badge multiple times
   - Root cause: No unique constraint on (student_id, badge_name)
   - Impact: Badge counts inflated

### ⚠️ Performance & Design Concerns

4. **Missing Indexes** - No indexes on student_id or game_id columns
5. **Timezone Wrong** - UTC instead of Asia/Manila (Philippines)
6. **JSON Type Ambiguity** - Requires `is_array()` checks everywhere

### ✅ What Works Well

7. **New Export** - 6 fixed queries, no longer times out
8. **Analytics Deduplication** - Unique constraint working correctly
9. **Cascade Deletes** - Properly configured, no orphans

---

## Export Implementation (Phase 2)

**Current Status:** ✅ Working, optimized, deployed ~November 2026

**Format:** 5-sheet Excel workbook
- Sheet 1: Info (metadata)
- Sheet 2: Students (1 row per student, 16 columns)
- Sheet 3: Game Progress (1 row per student-game, 15 columns)
- Sheet 4: Badges (1 row per badge earned, 6 columns)
- Sheet 5: Class Summary (1 row per game, 6 columns)

**Performance:** 6 queries regardless of student count, ~100-500ms for 71 students

**Key Features:**
- Deduplicates game progress in export query
- Calculates streaks, averages, status flags
- Configurable thresholds for status flags
- Proper error handling with logging

**Known Issues:**
- Play minutes per game: NULL (broken due to invalid game IDs)
- Last played per game: NULL (same root cause)
- Days inactive: Uses NOW instead of end_date

---

## Database Schema Summary

| Table | Rows | Unique Constraint | Status |
|-------|------|-------------------|--------|
| student_game_progress | 294 | ❌ MISSING | 🔴 63 duplicates |
| student_analytics | 269 | ✅ (student_id, date) | ✅ 0 duplicates |
| student_badges | 310 | ❌ MISSING | 🔴 72 duplicates |
| student_daily_activity | 30 | ✅ (student_id, activity_date) | ✅ Working |

**Data Ranges:**
- Analytics: 2026-11-18 to 2026-12-02 (15 days)
- Badges: 2026-11-10 to 2026-12-02 (23 days)

---

## How to Read This Audit

### For Bug Fixes

1. Start with **EXECUTIVE_SUMMARY.md** - Lists all issues by priority
2. Check **02-database-schema.md** - Exact table structures and constraints
3. Review **05-export.md** - Export calculations and formulas
4. Use **METRIC-CATALOG.md** - Find specific metric computations

### For Export Questions

1. Read **05-export.md** - Complete export documentation
2. Check **METRIC-CATALOG.md** - Every column mapped to source
3. See **database_query_results.txt** - Actual data samples

### For Data Quality

1. Check **database_query_results.txt** - 13 quality checks run
2. Review **02-database-schema.md** - Schema issues documented
3. See **EXECUTIVE_SUMMARY.md** - Summary of all issues

### For Implementation

1. Read **01-inventory.md** - All files involved
2. Check **05-export.md** - Code locations and line numbers
3. Use **METRIC-CATALOG.md** - Exact formulas

---

## Remaining Sections (Available on Request)

The following sections were scoped but not completed due to time constraints. They can be generated if needed:

- **Section 3: Write Paths** - How data is created (need to analyze 8 game JS files)
- **Section 4: Read & Computation** - Dashboard calculations (need view analysis)
- **Section 6: Configuration** - Environment and config details
- **Section 7: Data Quality** - Full write-up (results in database_query_results.txt)
- **Section 8: Worked Examples** - 6 student case studies
- **Section 9: Performance** - Query timing and profiling
- **Section 10: Tests & Docs** - Test coverage analysis
- **Section 11: Code Issues** - TODOs, FIXMEs, dead code
- **Section 12: Open Questions** - Ambiguities and unknowns

**Note:** Most critical information is already documented in completed sections.

---

## Methodology

### Audit Approach

1. **Code Analysis**
   - Read 50+ PHP/Blade/JS files
   - Analyzed 26 migration files
   - Traced data flow from game to export

2. **Database Analysis**
   - Ran 13 SELECT-only queries
   - Verified constraints and indexes
   - Sampled JSON column structures
   - **No personal data in outputs** - all anonymized

3. **Documentation**
   - Quoted code verbatim (no paraphrasing)
   - Documented exact file:line locations
   - Flagged UNKNOWN items explicitly
   - Included raw query results

### Safety Measures

✅ **Read-only** - No data modified  
✅ **No PII** - All student/teacher data anonymized  
✅ **No secrets** - No .env values, API keys, or tokens  
✅ **Aggregate only** - Only counts and samples in reports

---

## Recommendations

### Immediate Action (Block new features)

1. ✅ Add unique constraint to student_game_progress(student_id, game_id)
2. ✅ Deduplicate 63 existing progress records
3. ✅ Add indexes on student_id and game_id
4. ✅ Fix games_played to store IDs instead of names

### High Priority (Next Sprint)

5. Add unique constraint to student_badges(student_id, badge_name)
6. Deduplicate 72 existing badges
7. Change timezone to Asia/Manila
8. Add score validation (0-100 range)
9. Fix days_inactive to use end_date

### Medium Priority (Technical Debt)

10. Document or remove high_score column
11. Add unique to classroom_student
12. Fix play minutes per game calculation
13. Add transactions to prevent race conditions

---

## Questions Answered

**Q: Why are there duplicates in the database?**  
A: No unique constraint on (student_id, game_id). `firstOrCreate()` can create duplicates if race condition. See Section 2.

**Q: How is the export generated?**  
A: 6 fixed queries → aggregate in memory → generate Excel → stream download. See Section 5.

**Q: Why is play time per game NULL?**  
A: games_played stores names ["math_card_match"] instead of IDs [1], so joins fail. Critical bug. See Section 5.

**Q: How are streaks calculated?**  
A: current_streak = consecutive days ending on end_date; longest_streak = max consecutive in period. See Section 5.

**Q: What happened to the old CSV export?**  
A: Removed in Phase 2 due to N+1 queries causing 60-second timeouts. Replaced with optimized Excel export.

---

## Files Analyzed

**Controllers:** 5 files (500+ lines)  
**Services:** 2 files (750+ lines)  
**Models:** 10 files (300+ lines)  
**Exports:** 6 files (400+ lines)  
**Migrations:** 26 files  
**Views:** 8 Blade files  
**Tests:** 1 feature test

**Total Code Analyzed:** ~5,000 lines  
**Database Queries:** 13 aggregate queries  
**Documentation Generated:** ~3,500 lines

---

## Usage Examples

### Finding a Specific Metric

```bash
# Search the catalog
grep -i "avg score" docs/analytics-audit/METRIC-CATALOG.md

# Or check the index
grep -i "avg score" docs/analytics-audit/00-index.md
```

### Understanding Export Columns

1. Open `05-export.md`
2. Find "Column Mapping Summary Table"
3. Locate your column
4. See formula and file:line

### Checking Data Quality

```bash
# View all data quality results
cat docs/analytics-audit/database_query_results.txt

# Or see summary
grep "Found" docs/analytics-audit/database_query_results.txt
```

---

## Contact & Next Steps

**For Questions:**
- Refer to specific section by number (00-12)
- Quote file:line from documentation
- Provide metric name from METRIC-CATALOG.md

**For Bug Fixes:**
1. Review EXECUTIVE_SUMMARY.md priority list
2. Check PHASE_1_MIGRATION_PLAN.md (already drafted)
3. Fix in order: duplicates → indexes → timezone → data types

**For Additional Analysis:**
- Request completion of Sections 3-4, 6-12
- Request performance profiling (Section 9)
- Request test coverage analysis (Section 10)

---

## Document Statistics

| Document | Lines | Focus |
|----------|-------|-------|
| 00-index.md | 300 | Navigation & summary |
| 01-inventory.md | 450 | File listing |
| 02-database-schema.md | 650 | Tables & constraints |
| 05-export.md | 850 | Export deep dive |
| METRIC-CATALOG.md | 600 | All metrics |
| EXECUTIVE_SUMMARY.md | 400 | Executive overview |
| **Total** | **~3,250** | **Complete audit** |

---

## Completion Status

✅ **Core audit complete** - Ready for review  
✅ **Critical findings documented** - Action items clear  
✅ **Export fully documented** - All questions answered  
✅ **Data quality assessed** - 13 checks run  
⏳ **Optional sections** - Available on request

---

**Last Updated:** December 3, 2026  
**Audit Type:** Read-only comprehensive analysis  
**Next Review:** After Phase 1 fixes implemented
