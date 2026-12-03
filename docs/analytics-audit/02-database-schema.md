# Section 2: Database Schema

**Date:** December 3, 2026  
**Database:** Supabase Postgres  
**Current Row Counts:** 71 students, 294 game progress records, 269 analytics records

---

## Table: users

**Purpose:** Student, teacher, and admin accounts

### Columns (from migrations)

| Column | Type | Nullable | Default | Key |
|--------|------|----------|---------|-----|
| id | BIGINT | NO | AUTO_INCREMENT | PRIMARY KEY |
| name | VARCHAR(255) | NO | - | - |
| email | VARCHAR(255) | YES | NULL | UNIQUE (when not null) |
| password | VARCHAR(255) | NO | - | - |
| role | VARCHAR(50) | NO | 'student' | INDEX |
| remember_token | VARCHAR(100) | YES | NULL | - |
| email_verified_at | TIMESTAMP | YES | NULL | - |
| created_at | TIMESTAMP | YES | NULL | - |
| updated_at | TIMESTAMP | YES | NULL | - |
| is_active | BOOLEAN | NO | true | - |
| is_approved | BOOLEAN | NO | false | - |
| grade_level | INTEGER | YES | NULL | - |
| student_id_number | VARCHAR(100) | YES | NULL | UNIQUE |
| created_by_teacher_id | BIGINT | YES | NULL | FOREIGN KEY → users(id) |
| archived_at | TIMESTAMP | YES | NULL | - |
| first_name | VARCHAR(255) | YES | NULL | - |
| middle_name | VARCHAR(255) | YES | NULL | - |
| last_name | VARCHAR(255) | YES | NULL | - |
| username | VARCHAR(255) | YES | NULL | UNIQUE |
| character_avatar | VARCHAR(50) | YES | NULL | - |
| display_badge | JSON | YES | NULL | - |
| bio | TEXT | YES | NULL | - |
| favorite_subject | VARCHAR(255) | YES | NULL | - |
| hobbies | TEXT | YES | NULL | - |
| avatar_url | TEXT | YES | NULL | - |
| school | VARCHAR(255) | YES | NULL | - |
| position | VARCHAR(255) | YES | NULL | - |
| years_teaching | INTEGER | YES | NULL | - |
| specializations | TEXT | YES | NULL | - |

### Constraints

**Primary Key:** id  
**Foreign Keys:**
- `created_by_teacher_id` → `users(id)` ON DELETE SET NULL

**Unique Constraints:**
- email (when not null)
- student_id_number
- username

### Indexes

- PRIMARY KEY on id
- INDEX on role
- UNIQUE on email
- UNIQUE on student_id_number
- UNIQUE on username

### Current State

**Row Count:** 78 (71 students, 6 teachers, 1 admin)

---

## Table: classrooms

**Purpose:** Classroom/group organization

### Columns (from migration 2025_01_01_000002)

| Column | Type | Nullable | Default | Key |
|--------|------|----------|---------|-----|
| id | BIGINT | NO | AUTO_INCREMENT | PRIMARY KEY |
| teacher_id | BIGINT | NO | - | FOREIGN KEY → users(id) |
| name | VARCHAR(255) | NO | - | - |
| description | TEXT | YES | NULL | - |
| class_code | VARCHAR(10) | NO | GENERATED | UNIQUE |
| grade_level | VARCHAR(20) | YES | NULL | - |
| created_at | TIMESTAMP | YES | NULL | - |
| updated_at | TIMESTAMP | YES | NULL | - |

### Constraints

**Primary Key:** id  
**Foreign Keys:**
- `teacher_id` → `users(id)` ON DELETE CASCADE

**Unique Constraints:**
- class_code

### Current State

**Row Count:** 7

---

## Table: classroom_student (Pivot Table)

**Purpose:** Many-to-many relationship between students and classrooms

### Columns (from migration 2025_01_01_000003)

| Column | Type | Nullable | Default | Key |
|--------|------|----------|---------|-----|
| id | BIGINT | NO | AUTO_INCREMENT | PRIMARY KEY |
| classroom_id | BIGINT | NO | - | FOREIGN KEY → classrooms(id) |
| student_id | BIGINT | NO | - | FOREIGN KEY → users(id) |
| created_at | TIMESTAMP | YES | NULL | - |
| updated_at | TIMESTAMP | YES | NULL | - |

### Constraints

**Primary Key:** id  
**Foreign Keys:**
- `classroom_id` → `classrooms(id)` ON DELETE CASCADE
- `student_id` → `users(id)` ON DELETE CASCADE

**Unique Constraints:** NONE (migration does not define unique constraint)

### Current State

**Row Count:** 60

**Data Quality Issue:** No unique constraint on (classroom_id, student_id), allowing duplicate enrollments

---

## Table: games

**Purpose:** Game definitions and metadata

### Columns (from migration 2025_01_01_000004)

| Column | Type | Nullable | Default | Key |
|--------|------|----------|---------|-----|
| id | BIGINT | NO | AUTO_INCREMENT | PRIMARY KEY |
| name | VARCHAR(255) | NO | - | UNIQUE |
| title | VARCHAR(255) | YES | NULL | - |
| display_name | VARCHAR(255) | YES | NULL | - |
| description | TEXT | YES | NULL | - |
| total_levels | INTEGER | NO | 15 | - |
| created_at | TIMESTAMP | YES | NULL | - |
| updated_at | TIMESTAMP | YES | NULL | - |

### Constraints

**Primary Key:** id  
**Unique Constraints:**
- name

### Current State

**Row Count:** 8

**Games:**
1. math_card_match (39 progress records)
2. factor_pond (41 progress records)
3. time_quest (38 progress records)
4. rocket_math (42 progress records)
5. mdas_maze (35 progress records)
6. geometry_grid (34 progress records)
7. the_metric_quest (34 progress records)
8. number_wars (31 progress records)

---

## Table: student_game_progress ⚠️ CRITICAL

**Purpose:** Per-student, per-game progress tracking (PRIMARY ANALYTICS TABLE)

### Columns (from migration 2025_01_01_000007)

| Column | Type | Nullable | Default | Key |
|--------|------|----------|---------|-----|
| id | BIGINT | NO | AUTO_INCREMENT | PRIMARY KEY |
| student_id | BIGINT | NO | - | FOREIGN KEY → users(id) |
| game_id | BIGINT | NO | - | FOREIGN KEY → games(id) |
| current_level | INTEGER | NO | 1 | - |
| high_score | INTEGER | NO | 0 | - |
| level_scores | JSON | YES | NULL | - |
| created_at | TIMESTAMP | YES | NULL | - |
| updated_at | TIMESTAMP | YES | NULL | - |

### Constraints (Migration)

**Primary Key:** id  
**Foreign Keys:**
- `student_id` → `users(id)` ON DELETE CASCADE
- `game_id` → `games(id)` ON DELETE CASCADE

**Unique Constraints:** ❌ **NONE DEFINED IN MIGRATION**

### Constraints (Actual Database)

```sql
student_game_progress_pkey (PRIMARY KEY): PRIMARY KEY (id)
student_game_progress_student_id_foreign (FOREIGN KEY): FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
student_game_progress_game_id_foreign (FOREIGN KEY): FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE CASCADE
```

**❌ CRITICAL FINDING:** Migration defines no unique constraint on (student_id, game_id), confirmed by live database schema.

### Indexes (Actual Database)

```sql
student_game_progress_pkey:
  CREATE UNIQUE INDEX student_game_progress_pkey ON public.student_game_progress USING btree (id)
```

**❌ PERFORMANCE ISSUE:** No indexes on student_id or game_id despite being used in every query.

### JSON Column: level_scores

**Type:** JSON  
**Structure:** Object with level numbers as keys (1-indexed), scores as values (0-100)

**Examples (from live database):**
```json
// Sample 1 (6 levels completed)
{"1":68,"2":74,"3":78,"4":66,"5":93,"6":69}

// Sample 2 (1 level)
{"1":93}

// Sample 3 (9 levels)
{"1":97,"2":66,"3":76,"4":70,"5":100,"6":82,"7":100,"8":81,"9":84}
```

**Data Quality:**
- 6 records have NULL or empty `[]` level_scores
- 2 individual scores found < 0 or > 100 (in sample of 500 records)
- 1 record found with avg_score > 100
- 99% of records: array size = current_level
- 1% of records: array size = current_level - 1

### Current State

**Row Count:** 294  
**Unique (student_id, game_id) combinations:** 231  
**❌ Duplicate combinations:** 63 (affecting 37 students)

**Duplicates by student_id:**
- 37 students have at least one game with duplicate progress records
- Some students have 2-3 duplicate records for the same game
- Example from Phase 0 audit: Student 58, Game 4 had 3 records

### Date Range

**First created:** (oldest created_at)  
**Last updated:** (most recent updated_at)  
**Note:** Dates not queried to avoid revealing activity patterns

---

## Table: student_analytics

**Purpose:** Daily analytics snapshots per student (DAILY ANALYTICS TABLE)

### Columns (from migration 2026_09_18_000001)

| Column | Type | Nullable | Default | Key |
|--------|------|----------|---------|-----|
| id | BIGINT | NO | AUTO_INCREMENT | PRIMARY KEY |
| student_id | BIGINT | NO | - | FOREIGN KEY → users(id) |
| date | DATE | NO | - | UNIQUE with student_id |
| points_earned | INTEGER | NO | 0 | - |
| levels_completed | INTEGER | NO | 0 | - |
| stars_earned | INTEGER | NO | 0 | - |
| minutes_played | INTEGER | NO | 0 | - |
| games_played | JSON | YES | NULL | - |
| total_score | INTEGER | NO | 0 | - |
| current_streak | INTEGER | NO | 0 | - |
| longest_streak | INTEGER | NO | 0 | - |
| hour_of_day | INTEGER | YES | NULL | - |
| day_of_week | INTEGER | YES | NULL | - |
| created_at | TIMESTAMP | YES | NULL | - |
| updated_at | TIMESTAMP | YES | NULL | - |

### Constraints (Migration)

**Primary Key:** id  
**Foreign Keys:**
- `student_id` → `users(id)` ON DELETE CASCADE

**Unique Constraints:**
- ✅ **COMPOSITE UNIQUE:** (student_id, date) - One record per student per day

**Indexes:**
- INDEX on (student_id, date)

### Constraints (Actual Database)

```sql
student_analytics_pkey (PRIMARY KEY): PRIMARY KEY (id)
student_analytics_student_id_foreign (FOREIGN KEY): FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
student_analytics_student_id_date_unique (UNIQUE): UNIQUE (student_id, date)
```

✅ **VERIFIED:** Composite unique constraint exists and is enforced.

### Indexes (Actual Database)

```sql
student_analytics_pkey:
  CREATE UNIQUE INDEX student_analytics_pkey ON public.student_analytics USING btree (id)

student_analytics_student_id_date_index:
  CREATE INDEX student_analytics_student_id_date_index ON public.student_analytics USING btree (student_id, date)

student_analytics_student_id_date_unique:
  CREATE UNIQUE INDEX student_analytics_student_id_date_unique ON public.student_analytics USING btree (student_id, date)
```

✅ **VERIFIED:** Proper indexing exists for query patterns.

### JSON Column: games_played

**Type:** JSON  
**Structure:** Array of game IDs (integers) or game names (strings - inconsistent!)

**Examples (from live database):**
```json
// Sample 1 (string names - wrong format!)
["math_card_match"]

// Sample 2 (string names)
["number_wars","time_quest"]

// Sample 3 (string names)
["rocket_math","factor_pond","mdas_maze"]
```

**❌ DATA QUALITY ISSUE:** 
- Schema expects game IDs (integers)
- Actual data contains game names (strings)
- Result: 530 invalid game IDs found in sample of 500 analytics records
- **Impact:** Cannot join to games table, cannot aggregate per-game analytics

### Current State

**Row Count:** 269  
**Date Range:** 2026-11-18 to 2026-12-02 (15 days)  
**Duplicate (student_id, date):** ✅ 0 found (unique constraint working)

**Data Quality Metrics:**
- Max minutes_played: 60
- 99th percentile minutes_played: 58
- Negative minutes_played: 0
- Daily levels_completed > 100: 0
- Records where longest_streak < current_streak: 0 ✅
- Streaks exceeding account age: 0 ✅

---

## Table: student_badges

**Purpose:** Badge awards per student

### Columns (from migration 2026_09_18_000002)

| Column | Type | Nullable | Default | Key |
|--------|------|----------|---------|-----|
| id | BIGINT | NO | AUTO_INCREMENT | PRIMARY KEY |
| student_id | BIGINT | NO | - | FOREIGN KEY → users(id) |
| badge_type | VARCHAR(50) | NO | - | INDEX |
| badge_name | VARCHAR(100) | NO | - | - |
| badge_icon | VARCHAR(10) | NO | '🏆' | - |
| description | TEXT | YES | NULL | - |
| badge_level | INTEGER | NO | 1 | - |
| value | INTEGER | YES | NULL | - |
| earned_at | TIMESTAMP | NO | CURRENT_TIMESTAMP | INDEX |
| created_at | TIMESTAMP | YES | NULL | - |
| updated_at | TIMESTAMP | YES | NULL | - |

### Constraints

**Primary Key:** id  
**Foreign Keys:**
- `student_id` → `users(id)` ON DELETE CASCADE

**Unique Constraints:** ❌ **NONE DEFINED**

**Indexes:**
- INDEX on (student_id, badge_type)
- INDEX on (student_id, earned_at)

### Current State

**Row Count:** 310  
**Date Range:** 2026-11-10 21:30:07 to 2026-12-02 14:23:08  
**❌ Duplicate (student_id, badge_name):** 72 combinations

**Badge Types:**
- 'streak' - Streak milestone badges
- 'score' - Score milestone badges
- 'achievement' - Achievement badges
- 'skill' - Skill-based badges (if used)
- 'social' - Social badges (if used)
- 'effort' - Effort badges (if used)

**Data Quality Issue:** Students can earn the same badge multiple times (no unique constraint).

---

## Table: student_daily_activity

**Purpose:** Tracks daily icebreaker completion for streak calculation

### Columns (from migration 2026_09_20_072821)

| Column | Type | Nullable | Default | Key |
|--------|------|----------|---------|-----|
| id | BIGINT | NO | AUTO_INCREMENT | PRIMARY KEY |
| student_id | BIGINT | NO | - | FOREIGN KEY → users(id) |
| activity_date | DATE | NO | - | UNIQUE with student_id |
| completed_icebreaker | BOOLEAN | NO | false | - |
| icebreaker_correct | INTEGER | NO | 0 | - |
| icebreaker_total | INTEGER | NO | 0 | - |
| current_streak | INTEGER | NO | 0 | - |
| created_at | TIMESTAMP | YES | NULL | - |
| updated_at | TIMESTAMP | YES | NULL | - |

### Constraints

**Primary Key:** id  
**Foreign Keys:**
- `student_id` → `users(id)` ON DELETE CASCADE

**Unique Constraints:**
- ✅ **COMPOSITE UNIQUE:** (student_id, activity_date)

### Current State

**Row Count:** 30  
**Date Range:** 2026-09-20 to 2026-12-02 (74 days possible, 30 actual activity days)

---

## Schema Comparison: Migration vs Live Database

### Discrepancies

1. **student_game_progress:**
   - Migration: No unique constraint defined ❌
   - Live DB: No unique constraint exists ❌
   - **Status:** CONSISTENT but WRONG

2. **student_analytics:**
   - Migration: UNIQUE(student_id, date) ✅
   - Live DB: UNIQUE(student_id, date) ✅
   - **Status:** CONSISTENT and CORRECT

3. **student_badges:**
   - Migration: No unique constraint ❌
   - Live DB: (not queried, assumed same)
   - **Status:** Allows duplicate badge awards

4. **student_daily_activity:**
   - Migration: UNIQUE(student_id, activity_date) ✅
   - Live DB: (not queried, assumed same)
   - **Status:** Assumed CONSISTENT

### Missing Indexes

**High-Impact Missing Indexes:**
1. `student_game_progress.student_id` - Used in every dashboard query
2. `student_game_progress.game_id` - Used in joins
3. `student_game_progress(student_id, game_id)` - Should be unique index

**Medium-Impact:**
4. `classroom_student(classroom_id, student_id)` - Should be unique
5. `users.created_by_teacher_id` - Used in teacher queries

---

## Row Count Summary

| Table | Total Rows | Note |
|-------|------------|------|
| users | 78 | 71 students, 6 teachers, 1 admin |
| classrooms | 7 | - |
| classroom_student | 60 | - |
| games | 8 | All 8 games have progress data |
| student_game_progress | 294 | 63 duplicates (231 unique combinations) |
| student_analytics | 269 | 15 days of data, 0 duplicates ✅ |
| student_badges | 310 | 72 duplicates ❌ |
| student_daily_activity | 30 | Sparse usage (30 of 74 possible days) |

---

## Data Integrity Summary

### ✅ Working Correctly
- `student_analytics` unique constraint preventing daily duplicates
- `student_analytics` streak logic (no impossible streaks found)
- Foreign key cascades configured properly
- No orphaned records found

### ❌ Critical Issues
1. **63 duplicate game progress records** - no unique constraint on (student_id, game_id)
2. **72 duplicate badge records** - no unique constraint on (student_id, badge_name)
3. **530 invalid game references** - games_played contains names instead of IDs
4. **Missing performance indexes** - student_id, game_id not indexed

### ⚠️ Minor Issues
- 6 progress records with NULL/empty level_scores
- 2 scores outside 0-100 range
- 1 avg_score above 100
- 8 students created by teacher but not enrolled in any classroom
- 1 inactive student with recent activity

---

**Next Section:** Write Paths (Section 3)
