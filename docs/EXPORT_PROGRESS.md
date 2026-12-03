# Teacher Export Progress Feature

## Overview

The Export Progress feature provides teachers with comprehensive student data in a multi-sheet Excel workbook. The export is optimized for performance, using a fixed number of database queries regardless of the number of students.

## Export Sheets

The workbook contains 5 sheets:

### 1. Info Sheet
Metadata about the export including:
- Export date and time
- Report period (start and end dates)
- Number of students and games
- Row counts for each sheet
- Status flag definitions
- Metric calculation explanations
- Performance metrics (query count, execution time)

### 2. Students Sheet
One row per student with:
- Student ID and name
- Grade level and classroom
- Last active date and days inactive
- Session counts and play time
- Current and longest streak
- Overall completion and accuracy percentages
- Badges earned
- Status flags

### 3. Game Progress Sheet
One row per unique (student, game) pair with:
- Student ID
- Game name and display name
- Levels completed and available
- Completion percentage
- Highest level reached
- Best score and average score
- Accuracy percentage
- Play minutes for that game
- Last played date
- Class average score
- Difference versus class average

### 4. Badges Sheet
One row per badge earned in the period with:
- Student ID
- Badge name, type, and level
- Value and date earned

### 5. Class Summary Sheet
One row per (classroom, game) pair with:
- Classroom name
- Game display name
- Number of active students
- Average completion, score, and accuracy

## Query Parameters

### Date Range
- `start_date` (optional): Report period start date (YYYY-MM-DD)
- `end_date` (optional): Report period end date (YYYY-MM-DD)
- **Default**: Last 7 days

**Example**:
```
/teacher/export-progress?start_date=2026-11-01&end_date=2026-12-03
```

### Classroom Filter
- `classroom_id` (optional): ID of specific classroom to export
- **Default**: All teacher's classrooms

**Example**:
```
/teacher/export-progress?classroom_id=5
```

### Combined Example
```
/teacher/export-progress?start_date=2026-11-15&end_date=2026-12-03&classroom_id=5
```

## Status Flags

Flags are automatically computed based on configurable thresholds:

| Flag | Condition | Configurable Threshold |
|------|-----------|------------------------|
| "Never played" | Student has no activity in period | N/A |
| "Inactive 7+ days" | Days since last activity >= threshold | `inactive_days` (default: 7) |
| "Low accuracy" | Overall accuracy < threshold | `low_accuracy` (default: 60%) |
| "Needs support" | Completion < threshold AND sessions >= min | `needs_support_completion` (default: 30%), `needs_support_sessions` (default: 3) |
| "Top performer" | Accuracy >= threshold AND completion >= threshold | `top_performer_accuracy` (default: 90%), `top_performer_completion` (default: 80%) |

**Configuration**: Edit `config/export_progress.php` to adjust thresholds.

## Metric Definitions

### Days Inactive
- **Formula**: `floor(export_date - last_active_date)`
- **Range**: >= 0 (non-negative integer)
- **Blank**: If student never played in period

### Current Streak
- **Definition**: Consecutive days of activity ending on period end date
- **Value**: 0 if student not active on period end date

### Longest Streak
- **Definition**: Maximum consecutive days of activity within the period
- **Range**: >= 0

### Completion %
- **Formula**: `(levels_completed / total_levels) × 100`
- **Range**: 0-100%

### Accuracy %
- **Formula**: `average_score` (assuming scores are 0-100 scale)
- **Range**: 0-100%

### Difference vs Class
- **Formula**: `student_avg_score - class_avg_score`
- **Range**: Can be negative (below average) or positive (above average)

## Performance

### Query Optimization
- **Fixed query count**: 6 queries total, regardless of student count
- **No N+1 queries**: All data fetched with `whereIn()` queries
- **Deduplication**: Only latest game progress per (student, game)
- **Date filtering**: Analytics and badges filtered at query level

### Expected Performance
- **100 students**: < 10 seconds
- **20 students**: < 3 seconds

### Monitoring
Export metrics are logged to `storage/logs/laravel.log`:
```json
{
  "teacher_id": 15,
  "start_date": "2026-11-26",
  "end_date": "2026-12-03",
  "classroom_id": null,
  "student_count": 20,
  "query_count": 6,
  "execution_time_ms": 2847.52
}
```

## Data Accuracy

### Deduplication
If multiple `student_game_progress` records exist for the same (student, game), only the **latest** (by `updated_at`) is included.

### Empty Cells
Missing or non-applicable data is represented as:
- **Empty cell** (not "N/A", "Never", or text)
- Proper cell types (dates as dates, numbers as numbers)

### Date Range Consistency
All metrics, streaks, and class averages use the **same report period**. The date range shown on the Info sheet applies to all data.

### Play Minutes Per Game
Estimated by distributing daily `minutes_played` equally across games played that day (from `games_played` JSON array).

## Error Handling

### Validation Errors
- Invalid date range → 422 response with error details
- Missing required parameters → validation error messages

### Authorization Errors
- Teacher tries to export another teacher's classroom → 403 Forbidden

### Query Timeout
- Database queries exceed timeout → 500 error with user-friendly message
- Teachers advised to narrow date range or filter to specific classroom

### No Students Found
- Export generates successfully with:
  - Empty sheets (headers only)
  - Info sheet showing "0 students"
  - `Export Complete = "Yes"`

## Troubleshooting

### Export is slow
1. Check query count in logs (should be 6)
2. Narrow the date range
3. Filter to specific classroom
4. Check database connection latency

### Wrong data values
1. Verify date range is correct (shown on Info sheet)
2. Check that student is in teacher's classroom
3. Verify student has analytics/progress in the period
4. Check flag thresholds in `config/export_progress.php`

### Missing students
1. Verify students are enrolled in teacher's classrooms
2. Check classroom filter is not excluding them
3. Verify students have `role = 'student'`

## Technical Details

### Dependencies
- `maatwebsite/excel` v3.1.70+
- `phpoffice/phpspreadsheet` v1.30.9+

### File Structure
```
app/
  Services/
    ExportProgressService.php       # Data aggregation
  Exports/
    StudentProgressExport.php       # Main export class
    Sheets/
      InfoSheet.php
      StudentsSheet.php
      GameProgressSheet.php
      BadgesSheet.php
      ClassSummarySheet.php
config/
  export_progress.php               # Configuration
tests/
  Feature/
    TeacherExportProgressTest.php   # Tests
```

### Key Classes
- **ExportProgressService**: Fetches and aggregates data
- **StudentProgressExport**: Creates multi-sheet Excel file
- **TeacherController@exportProgress**: Handles route, validation, authorization

## Future Enhancements

Planned improvements:
1. **Question-level tracking**: Track specific mistakes and skill gaps
2. **Weekly trend analysis**: Compare current period to previous period
3. **Custom column selection**: Let teachers choose which columns to export
4. **Scheduled exports**: Automatic weekly email exports
5. **Chart generation**: Embedded charts in Excel sheets

---

**Last Updated**: December 3, 2026  
**Version**: 2.0 (Rebuilt Export)
