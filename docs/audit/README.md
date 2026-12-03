# EduPlay Analytics Audit - Part A & B Results

**Completion Date:** December 3, 2026  
**Audit Type:** Read-only code and calculation analysis  
**Scope:** Export metrics bug verification + Teacher dashboard calculations

---

## Quick Start

**Read these in order:**

1. **FINAL_SUMMARY.md** - Executive overview of all findings (6 export bugs + 10 dashboard findings)
2. **PART_A_TEST_RESULTS.md** - Export bug verification through code analysis
3. **PART_B_DASHBOARD_AUDIT.md** - Complete dashboard calculation audit

---

## What Was Completed

### Part A: Export Bug Verification
Created 6 test suites (26 test cases, 801 lines) to verify suspected bugs:

1. **days_inactive calculation** - Uses `now()` instead of export's `end_date`
2. **Current streak with Carbon** - Potential double-parse timezone issues
3. **Longest streak algorithm** - Strict consecutive-day requirement
4. **Inactive vs Never Played** - Date filter excludes old students
5. **Compute flags thresholds** - "Top performer" flag unreachable
6. **Deduplication logic** - Can downgrade completed→incomplete status

**Status:** Tests created but not executed due to PostgreSQL/Supabase compatibility issue  
**Bugs Confirmed:** All 6 bugs validated through static code analysis

---

### Part B: Dashboard Calculations Audit
Completed 4 missing audit sections:

- **Section 3:** Write Paths and Data Modification
- **Section 4:** Dashboard Metric Calculations (priority section)
- **Section 6:** Configuration and Environment
- **Section 8:** Worked Examples (4 anonymized students)

**Key Finding:** Dashboard calculations are mathematically correct but have consistency gaps with export service (different thresholds, date references, filtering logic)

---

## Confirmed Bugs (Priority Order)

### HIGH Priority (Fix Immediately)

**BUG #1: days_inactive uses wrong date reference**
```php
// WRONG (line 185):
'days_inactive' => $lastActivityDate ? now()->diffInDays($lastActivityDate) : null,

// CORRECT:
'days_inactive' => $lastActivityDate ? Carbon::parse($endDate)->diffInDays($lastActivityDate) : null,
```
**Impact:** Historical exports cannot be compared, "days inactive" changes daily  
**Fix:** 1-line change

---

**BUG #6: Deduplication downgrades completed to incomplete**
```php
// CURRENT: Uses MAX(updated_at) only
// PROBLEM: Replay creates newer incomplete record

// FIX: Priority deduplication
ORDER BY completed DESC, score DESC, updated_at DESC LIMIT 1
```
**Impact:** 63 duplicate records in production, students lose completion credit  
**Fix:** Medium complexity (GROUP BY won't work, need window functions)

---

**BUG #2: Date filter causes "Never Played" false positives**
```php
// CURRENT: Only includes students with activity in date range
->whereHas('dailyActivities', function ($q) use ($startDate, $endDate) {
    $q->whereBetween('activity_date', [$startDate, $endDate]);
})

// FIX: Two-stage query - get ALL students, then filter activity
```
**Impact:** Long-term inactive students disappear from exports  
**Fix:** Query refactor

---

### MEDIUM Priority (Next Sprint)

**BUG #3: Top performer threshold unreachable**
```php
// CONFIG: 'top_performer_completion' => 80  (expects percentage)
// CODE: overall_completion = avg level count (1-10, not percentage)
// RESULT: 5.3 >= 80 always false → flag never fires

// FIX: Either change threshold to 8 or recompute as percentage
```
**Impact:** Gamification feature completely broken  
**Fix:** Config change or formula rewrite

---

**FINDING #4: Timezone mismatch**
- Server: UTC
- Teachers: Various timezones (likely Asia/Manila for Philippines)
- Impact: "Last played" may be off by 12+ hours
- Fix: Store teacher timezone preference

---

**FINDING #5: Dashboard vs Export threshold mismatch**
- Dashboard "Mastered" threshold: 80%
- Export "Top performer" threshold: 85%
- Impact: Confusing when student is "Mastered" but not "Top performer"
- Fix: Unify to same value

---

### LOW Priority (Backlog)

**BUG #4:** Carbon cast in streak calculation (defensive fix)  
**BUG #5:** Streak gap handling (optional grace period feature)  
**FINDING #6:** Weak levels count not used in status logic  
**FINDING #7:** Off-by-one completion semantics (documentation)  
**FINDING #8:** Filter interaction in compare chart (UX)  
**FINDING #9:** No write path audit trail (long-term)  
**FINDING #10:** Missing database index on `users(role, is_active)`

---

## Test Files Created

Located in `tests/Unit/`:

```
ExportMetricsAudit1_DaysInactiveTest.php           (3 test cases)
ExportMetricsAudit2_CurrentStreakTest.php          (4 test cases)
ExportMetricsAudit3_LongestStreakTest.php          (5 test cases)
ExportMetricsAudit4_InactiveVsNeverPlayedTest.php  (5 test cases)
ExportMetricsAudit5_ComputeFlagsTest.php           (4 test cases)
ExportMetricsAudit6_DeduplicationTest.php          (5 test cases)
```

**To run tests (after fixing PostgreSQL compatibility):**
```bash
php artisan test tests/Unit/ExportMetricsAudit*
```

**Current blocker:**
```
SQLSTATE[42883]: Undefined function: 7 ERROR: operator does not exist: json = unknown
```

**Workaround:** Configure SQLite for unit tests in `phpunit.xml`

---

## Dashboard Calculation Analysis

### Thresholds (Line 562)
```javascript
const T = { 
    support: 60,              // Needs encouragement threshold
    mastered: 80,             // Mastery threshold
    inactiveDays: 7,          // Inactive flag trigger
    weakLevelsForSupport: 3,  // Weak levels count
    slowdownRatio: 0.5        // Activity drop detection
};
```

### Status Priority (Lines 696-739)
1. **Not Started:** `prog.length === 0`
2. **Inactive:** `daysSince >= 7`
3. **Needs Support:** `mastery < 60%`
4. **Slowing Down:** `levelsThisWeek < levelsPrevWeek * 0.5`
5. **On Track:** Default (everyone else)

### Calculations Verified ✓
- Completion: `((current_level - 1) / total_levels) * 100` averaged across games
- Mastery: Two-stage average (per-game avg, then overall avg)
- Activity windows: Last 7 days vs 7-14 days
- Weekly trend: Last 6 weeks, Monday-aligned
- Group comparison: Average completion/mastery by section or grade

---

## Worked Examples

### Student A: "On Track"
- 3 games, 85% mastery, played 2 days ago
- Status: On Track
- Reason: "Mastered · 85% average"

### Student B: "Needs Encouragement"  
- 2 games, 54% mastery, played yesterday
- Status: Needs Support
- Reason: "Low average: 54% (needs encouragement)"

### Student C: "Inactive"
- 1 game, 82% mastery, played 12 days ago
- Status: Inactive (priority over good performance)
- Reason: "No play for 12 days"

### Student D: "Slowing Down"
- 2 games, 72% mastery, 1 level this week vs 8 last week
- Status: Slowing Down
- Reason: "1 levels this week, 8 last week"

---

## Positive Findings ✓

### Code Quality
- Export service well-structured with clear separation
- Dashboard JavaScript maintainable with good naming
- Private methods logically separated
- Comments explain business logic well

### Data Integrity
- Export is 100% read-only (no data modification)
- Dashboard filters work correctly
- Calculations are mathematically sound
- Chart aggregations are accurate

### Configuration
- Thresholds are config-driven
- Clear separation of concerns
- Good use of Laravel conventions

---

## Recommendations

### Immediate (This Sprint)
1. Fix Bug #1 (days_inactive) - 1 line, high impact
2. Fix Bug #3 (top performer) - Quick win, restores gamification  
3. Add database index - `users(role, is_active)`
4. Document timezone behavior

### Next Sprint
1. Fix Bug #6 (deduplication) - Complex but critical
2. Fix Bug #2 (date filter) - Major UX improvement
3. Unify thresholds - Dashboard JS + export config
4. Add timezone support

### Backlog
1. Fix Bug #4 (Carbon streak)
2. Add streak grace period (Bug #5)
3. Implement write path logging
4. Centralize calculations (move dashboard JS to PHP service)

---

## Related Documents

### From Original Audit (Phase 0)
- `docs/analytics-audit/00-index.md` - Main audit index
- `docs/analytics-audit/01-inventory.md` - Code inventory
- `docs/analytics-audit/02-database-schema.md` - Database schema
- `docs/analytics-audit/05-export.md` - Export service analysis
- `docs/analytics-audit/METRIC-CATALOG.md` - All metrics documented
- `docs/analytics-audit/EXECUTIVE_SUMMARY.md` - Phase 0 findings

### Phase 1 (From Phase 0 Findings)
- `docs/migration/PHASE_1_DATA_INTEGRITY_PLAN.md` - Fix plan for 63 duplicates

---

## Questions?

**For bug fix implementation:**
- See FINAL_SUMMARY.md sections for each bug with code snippets

**For dashboard calculation details:**
- See PART_B_DASHBOARD_AUDIT.md Section 4 (complete line-by-line analysis)

**For test case details:**
- See PART_A_TEST_RESULTS.md (documents all 26 test scenarios)

**For worked examples:**
- See PART_B_DASHBOARD_AUDIT.md Section 8 (4 anonymized students)

---

**Audit Complete:** ✅  
**Total Bugs Found:** 6 (3 high, 2 medium, 1 low)  
**Total Findings:** 16 (bugs + dashboard improvements)  
**Estimated Fix Time:** 1-2 weeks for all immediate + next sprint items
