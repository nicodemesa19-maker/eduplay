# Section 1: Inventory

**Date:** December 3, 2026  
**Auditor:** Kiro AI  
**Scope:** Teacher dashboard and export analytics

---

## Routes

### Web Routes (routes/web.php)

**Teacher Routes (lines 164-205):**
- Line 165: `GET /teacher/dashboard` → `TeacherController@dashboard` - Main teacher dashboard with analytics
- Line 166: `GET /teacher/classrooms` → `TeacherController@classrooms` - Classroom list view
- Line 167: `GET /teacher/students` → `TeacherController@students` - Student list with progress data
- Line 170: `GET /teacher/export-progress` → `TeacherController@exportProgress` - Export student progress to Excel
- Line 174: `GET /teacher/classroom/{id}` → `TeacherController@showClassroom` - Individual classroom view with student analytics
- Line 186: `GET /teacher/progress-api` → `TeacherController@progressApi` - JSON API endpoint for dashboard data

**Admin Routes (lines 153-161):**
- Line 154: `GET /admin/dashboard` → `AdminController@dashboard` - Admin dashboard (may include system-wide analytics)
- Line 154: `GET /admin/pending-teachers` → `AdminController@pendingTeachers` - Teacher approval list
- Line 158: `GET /admin/manage-users` → `AdminController@manageUsers` - User management with counts

**Student Routes (analyzed for write paths):**
- Student game progress updates (analyzed in Section 3)

---

## Controllers

### Teacher Analytics Controllers

**app/Http/Controllers/Auth/TeacherController.php**
- Purpose: Main controller for teacher dashboard, classroom management, student progress display, and export
- Methods:
  - `dashboard()` - Renders teacher dashboard with analytics summary
  - `students()` - Lists all students with progress metrics
  - `showClassroom()` - Shows individual classroom with student analytics
  - `exportProgress()` - Generates Excel export of student progress (NEW IMPLEMENTATION)
  - `progressApi()` - JSON API for dashboard real-time updates
  - `createStudent()` - Creates student accounts
  - `updateStudent()` - Updates student data
  - `deleteStudent()` - Deletes students
  - `addStudentsToClassroom()` - Enrolls students in classrooms
  - `removeStudentFromClassroom()` - Unenrolls students

**app/Http/Controllers/Auth/StudentController.php**
- Purpose: Student gameplay and progress tracking (write path for analytics data)
- Methods:
  - `updateProgress()` - Updates `student_game_progress` after game play (PRIMARY WRITE PATH)
  - `recordDailyAnalytics()` - Updates `student_analytics` daily metrics (SECONDARY WRITE PATH)
  - `checkAndAwardBadges()` - Awards badges based on progress
  - `getLearningStatsData()` - Computes student analytics (may overlap with teacher view logic)
  - `calculateStreak()` - Calculates current and longest streaks
  - `analyzeBehaviorPatterns()` - Computes best day/time patterns
  - `calculateSkillLevels()` - Computes per-game skill ratings

**app/Http/Controllers/Auth/AdminController.php**
- Purpose: Admin functions (may touch analytics indirectly)
- Methods: (need to verify if any compute or display analytics)

**app/Http/Controllers/TeacherStudentProfileController.php**
- Purpose: Teacher view of individual student profiles with detailed analytics
- Methods: (need to inventory)

**app/Http/Controllers/TeacherProfileController.php**
- Purpose: Teacher profile management (likely no analytics)

---

## Services

**app/Services/ExportProgressService.php**
- Purpose: NEW Excel export service (Phase 2 rebuild)
- Implements 5-sheet Excel export with optimized queries
- Methods:
  - `getData()` - Main entry point, returns all 5 sheets
  - `fetchStudents()` - Gets students for selected classroom/grade
  - `fetchGameProgress()` - Gets progress data with deduplication
  - `fetchAnalytics()` - Gets analytics summaries
  - `fetchBadges()` - Gets badge data
  - `calculateCurrentStreak()` - Computes current streak from analytics
  - `calculateLongestStreak()` - Computes longest streak from analytics
  - `formatStudentId()` - Formats student ID display

**app/Services/SupabaseStorageService.php**
- Purpose: File storage for avatars (not analytics-related)

---

## Models and Relationships

### Core Analytics Models

**app/Models/User.php**
- Purpose: Student, teacher, and admin accounts
- Relationships:
  - `classrooms()` - belongsToMany via `classroom_student`
  - `gameProgress()` - hasMany `StudentGameProgress`
  - `analytics()` - hasMany `StudentAnalytic`
  - `badges()` - hasMany `StudentBadge`
  - `dailyActivities()` - hasMany `StudentDailyActivity`
  - `teacherNotifications()` - hasMany `TeacherNotification`
- Accessors: (need to check for computed fields)
- Scopes: (need to check for query filters)

**app/Models/StudentGameProgress.php**
- Purpose: Stores per-student, per-game progress
- Relationships:
  - `student()` - belongsTo `User`
  - `game()` - belongsTo `Game`
- Accessors:
  - `getAvgScoreAttribute()` - Computes average score from `level_scores` array
- Casts:
  - `level_scores` => `array` (JSON column)

**app/Models/StudentAnalytic.php**
- Purpose: Daily analytics snapshots per student
- Relationships:
  - `student()` - belongsTo `User`
- Scopes:
  - `dateRange($startDate, $endDate)` - Filter by date range
  - `lastDays($days)` - Filter last N days
- Casts:
  - `date` => `date`
  - `games_played` => `array` (JSON column)
  - All integer fields cast to `integer`

**app/Models/StudentBadge.php**
- Purpose: Badge awards per student
- Relationships:
  - `student()` - belongsTo `User`
- Constants:
  - `TYPE_STREAK` - Streak-based badges
  - `TYPE_SCORE` - Score milestone badges
  - `TYPE_ACHIEVEMENT` - Achievement badges

**app/Models/Game.php**
- Purpose: Game definitions
- Relationships:
  - `progress()` - hasMany `StudentGameProgress`
- Fields: `name`, `title`, `description`, `total_levels`

**app/Models/Classroom.php**
- Purpose: Classroom/group management
- Relationships:
  - `students()` - belongsToMany `User` via `classroom_student`
  - `teacher()` - belongsTo `User`
- Fields: `name`, `class_code`, `grade_level`, `teacher_id`

**app/Models/StudentDailyActivity.php**
- Purpose: Tracks daily icebreaker completion for streak calculation
- Relationships:
  - `student()` - belongsTo `User`
- Fields: `activity_date`, `completed_icebreaker`, `current_streak`

**app/Models/ClassLeaderboard.php**
- Purpose: Pre-computed or cached leaderboard data (need to verify if used)

**app/Models/TeacherNotification.php**
- Purpose: Notifications to teachers about student activity
- Relationships:
  - `teacher()` - belongsTo `User`
  - `student()` - belongsTo `User`

---

## Exports

**app/Exports/StudentProgressExport.php**
- Purpose: Main Maatwebsite/Excel export class
- Implements `WithMultipleSheets` interface
- Returns array of sheet objects

**app/Exports/Sheets/InfoSheet.php**
- Purpose: Export metadata sheet (teacher, classroom, date range)

**app/Exports/Sheets/StudentsSheet.php**
- Purpose: Student roster with summary metrics
- Columns: Student ID, Name, Email, Grade, Total Score, Games Played, Status

**app/Exports/Sheets/GameProgressSheet.php**
- Purpose: Detailed per-game progress (one row per student-game combination)
- Columns: Student ID, Name, Game, Current Level, Total Levels, Completion %, Avg Score, Last Played

**app/Exports/Sheets/BadgesSheet.php**
- Purpose: Badge awards per student
- Columns: Student ID, Name, Badge Name, Earned Date, Badge Type

**app/Exports/Sheets/ClassSummarySheet.php**
- Purpose: Aggregated class-level statistics
- Rows: Total Students, Active Students, Total Games, Avg Completion Rate, etc.

---

## Blade Views

### Teacher Views

**resources/views/teacher/dashboard.blade.php**
- Purpose: Main teacher dashboard with analytics widgets
- Displays: student count, activity charts, recent progress, class averages
- JavaScript: Dashboard initialization, chart rendering, real-time updates

**resources/views/teacher/students.blade.php**
- Purpose: Student list with progress overview
- Displays: student table with scores, levels, last activity
- JavaScript: Filtering, sorting, student management modals

**resources/views/teacher/classrooms.blade.php**
- Purpose: Classroom list and management
- Displays: classroom cards with student counts and stats

**resources/views/teacher/view-classroom.blade.php**
- Purpose: Individual classroom detail view
- Displays: student progress within specific classroom, class-level analytics
- JavaScript: Student progress charts, export button

**resources/views/teacher/student-profile.blade.php**
- Purpose: Detailed individual student analytics
- Displays: game-by-game progress, badges, activity timeline, skill breakdown

**resources/views/teacher/profile.blade.php**
- Purpose: Teacher profile settings (not analytics)

**resources/views/teacher/jeopardy-play.blade.php**
- Purpose: Jeopardy game interface (not analytics)

**resources/views/teacher/jeopardy-edit.blade.php**
- Purpose: Jeopardy game editor (not analytics)

### Student Views (for write path analysis)

**resources/views/student/dashboard.blade.php**
- Purpose: Student dashboard (may trigger analytics reads)
- JavaScript: May call endpoints that update `student_analytics`

**resources/views/student/learning-stats.blade.php**
- Purpose: Student's own analytics view
- May share calculation logic with teacher dashboard

**resources/views/student/progress.blade.php**
- Purpose: Student progress page

**resources/views/student/game-map.blade.php**
- Purpose: Game level selection interface
- May trigger progress reads

**resources/views/games/*.blade.php** (8 game files)
- Purpose: Game interfaces that POST to `StudentController@updateProgress`
- Each game sends score and level data via AJAX

---

## JavaScript Files

### Analytics-Related JS

**public/js/game-feedback.js**
- Purpose: Game completion feedback and progress updates
- May contain AJAX calls to `updateProgress` endpoint

**Inline JavaScript in Blade Views:**
- `teacher/dashboard.blade.php` - Chart rendering, dashboard widgets
- `teacher/view-classroom.blade.php` - Classroom analytics charts
- `teacher/students.blade.php` - Student table interactions
- `teacher/student-profile.blade.php` - Individual student charts
- `games/*.blade.php` - Game-to-server progress reporting

**Chart Libraries:**
- Need to identify which library is used (Chart.js, ApexCharts, D3.js, etc.)

---

## Migrations

**Analytics-Related Migrations:**

1. `database/migrations/2014_10_12_100000_create_password_resets_table.php` - Password resets (not analytics)

2. `database/migrations/2025_01_01_000001_create_users_table.php` - User accounts
   - Includes `role` field (student/teacher/admin)
   - Includes `is_active` field for student status

3. `database/migrations/2025_01_01_000002_create_classrooms_table.php` - Classrooms
   - Fields: `name`, `class_code`, `grade_level`, `teacher_id`

4. `database/migrations/2025_01_01_000003_create_classroom_student_table.php` - Pivot table
   - Links students to classrooms (many-to-many)

5. `database/migrations/2025_01_01_000004_create_games_table.php` - Game definitions
   - Fields: `name`, `title`, `description`, `total_levels`

6. `database/migrations/2025_01_01_000005_create_quizzes_table.php` - Quizzes (may not be used for analytics)

7. `database/migrations/2025_01_01_000006_create_quiz_questions_table.php` - Quiz questions

8. `database/migrations/2025_01_01_000007_create_student_game_progress_table.php` - **PRIMARY ANALYTICS TABLE**
   - Fields: `student_id`, `game_id`, `current_level`, `high_score`, `level_scores` (JSON)
   - Foreign keys with CASCADE delete

9. `database/migrations/2026_06_12_091452_create_sessions_table.php` - Laravel sessions (not analytics)

10. `database/migrations/2026_06_16_000001_add_is_active_to_users_table.php` - Student active status

11. `database/migrations/2026_08_20_000001_add_student_fields_to_users_table.php` - Additional student fields

12. `database/migrations/2026_09_18_000001_create_student_analytics_table.php` - **DAILY ANALYTICS TABLE**
    - Fields: `student_id`, `date`, `points_earned`, `levels_completed`, `stars_earned`, `minutes_played`, `games_played` (JSON), `total_score`, `current_streak`, `longest_streak`, `hour_of_day`, `day_of_week`
    - **UNIQUE constraint on (student_id, date)**

13. Additional migrations (need to list all in database/migrations):
    - Student badges
    - Student daily activity
    - Notifications
    - Profile change logs
    - Class leaderboards

---

## Configuration Files

**config/app.php**
- Timezone setting: `'timezone' => 'UTC'` (NOTE: Should be Asia/Manila for Philippines)

**config/database.php**
- Database connection configuration
- Default connection: `pgsql` (Supabase Postgres)

**config/filesystems.php**
- File storage configuration (Supabase storage for avatars)

**config/export_progress.php** (NEW in Phase 2)
- Export configuration
- Flag thresholds
- Default date ranges

**config/services.php**
- External service configuration (Supabase API keys)

**config/queue.php**
- Queue configuration (may be used for async analytics processing)

**config/cache.php**
- Cache configuration (may cache analytics computations)

---

## Console Commands and Scheduler

**app/Console/Commands/SendDailyStudentEncouragement.php**
- Purpose: Daily command that sends encouragement notifications
- May read analytics data to determine message content
- Scheduled via `app/Console/Kernel.php`

**app/Console/Kernel.php**
- Purpose: Task scheduler configuration
- Need to check for scheduled analytics jobs

---

## Jobs and Queues

**Jobs directory:** `app/Jobs/` (need to list if exists)
- May contain async analytics processing jobs

---

## Event Listeners

**Events directory:** `app/Events/` (need to check if exists)
**Listeners directory:** `app/Listeners/` (need to check if exists)
- May contain event listeners that update analytics on certain actions

---

## Helpers

**app/Helpers/NotificationHelper.php**
- Purpose: Notification utility functions
- May format analytics data for notifications

---

## Form Requests

**Form Requests directory:** `app/Http/Requests/` (need to check if exists)
- May contain validation rules for analytics inputs

---

## Tests

**tests/Feature/TeacherExportProgressTest.php**
- Purpose: Tests for the export feature
- 10 test cases covering export functionality

**tests/Feature/** (need to list all test files)
- May contain additional analytics tests

**tests/Unit/** (need to check)
- May contain unit tests for model accessors and calculations

---

## Factories and Seeders

**database/factories/UserFactory.php**
- Creates fake users for testing

**database/factories/GameFactory.php** (NEW in Phase 2)
- Creates fake games for testing

**database/seeders/DatabaseSeeder.php**
- Main seeder orchestration

**database/seeders/Grade4StudentsSeeder.php**
- Seeds Grade 4 student accounts with test data

**database/seeders/Grade5StudentsSeeder.php**
- Seeds Grade 5 student accounts with test data

---

## Documentation

**docs/EXPORT_PROGRESS.md** (NEW in Phase 2)
- User documentation for export feature
- Explains sheets, columns, filters

**docs/EXPORT_REBUILD_SUMMARY.md** (NEW in Phase 2)
- Technical documentation of Phase 2 export rebuild
- Query optimization details

**DAILY_NOTIFICATIONS_SETUP.md**
- Setup guide for daily notification command

**PHASE_0_FINDINGS.md** (NEW in Phase 0 audit)
- Data integrity inspection findings

**PHASE_1_MIGRATION_PLAN.md** (NEW - pending)
- Plan to fix duplicate records and add constraints

---

## API Endpoints (JSON)

**Teacher API Endpoints:**
- `GET /teacher/progress-api` - Returns JSON analytics data for dashboard

**Student API Endpoints (write paths):**
- POST endpoint for `StudentController@updateProgress` (need to verify route)
- May have additional API endpoints for real-time updates

---

## Third-Party Packages (Analytics-Related)

**Maatwebsite/Excel (v3.1.70)**
- Purpose: Excel export generation
- Used by: `StudentProgressExport` and sheet classes

**Chart Library (UNKNOWN)**
- Need to identify: Chart.js, ApexCharts, or other
- Used in: Teacher dashboard views for analytics visualization

---

## Summary Counts

- **Routes:** 20+ teacher routes, 1 export route, 1 progress API route
- **Controllers:** 5 controllers (Teacher, Student, Admin, TeacherStudentProfile, TeacherProfile)
- **Services:** 2 services (ExportProgressService, SupabaseStorageService)
- **Models:** 10+ models (User, StudentGameProgress, StudentAnalytic, StudentBadge, Game, Classroom, etc.)
- **Migrations:** 15+ migrations
- **Views:** 8 teacher views, 10+ student/game views
- **JavaScript Files:** 1 dedicated + inline scripts in views
- **Console Commands:** 1+ (daily encouragement)
- **Tests:** 1+ test file (TeacherExportProgressTest)

---

## Files Requiring Further Analysis

The following files need to be read in subsequent sections to complete the inventory:

1. All game view files (`resources/views/games/*.blade.php`) - To identify progress update AJAX calls
2. `app/Console/Kernel.php` - To identify scheduled analytics tasks
3. `app/Http/Controllers/TeacherStudentProfileController.php` - To inventory methods
4. `app/Http/Controllers/Auth/AdminController.php` - To check for analytics methods
5. Any files in `app/Jobs/`, `app/Events/`, `app/Listeners/` directories
6. Complete list of all migrations in `database/migrations/`
7. All test files in `tests/Feature/` and `tests/Unit/`
8. Chart library identification from Blade views or `package.json`

---

**Next Section:** Database Schema (Section 2)
