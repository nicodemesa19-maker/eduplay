<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Game;
use App\Models\User;
use App\Models\StudentGameProgress;
use App\Models\StudentGameAttempt;
use App\Models\StudentBadge;
use App\Models\StudentDailyActivity;
use Carbon\Carbon;

class GameProgressSeeder extends Seeder
{
    /**
     * Seed games and populate student progress for a week of activity.
     */
    public function run(): void
    {
        // Step 1: Seed Games
        $games = $this->seedGames();
        
        // Step 2: Get all students from Nick De Mesa's classroom
        $students = User::where('role', 'student')
            ->whereHas('classrooms', function($query) {
                $query->where('name', 'Grade 4 - De Mesa');
            })
            ->get();
        
        if ($students->isEmpty()) {
            $this->command->error('No students found in Grade 4 - De Mesa classroom');
            return;
        }
        
        $this->command->info("Found {$students->count()} students to populate");
        
        // Ask if should clear existing data
        if ($this->command->confirm('Clear existing game progress data for these students?', true)) {
            $this->clearExistingData($students);
        }
        
        // Step 3: Populate each student with unique progress
        foreach ($students as $index => $student) {
            $this->command->info("Populating data for student {$student->username}...");
            $this->populateStudentProgress($student, $games, $index);
        }
        
        $this->command->info('Game progress seeding completed!');
    }
    
    /**
     * Clear existing game progress data for students.
     */
    private function clearExistingData($students): void
    {
        $studentIds = $students->pluck('id')->toArray();
        
        $this->command->info('Clearing existing data...');
        
        StudentGameProgress::whereIn('student_id', $studentIds)->delete();
        StudentGameAttempt::whereIn('student_id', $studentIds)->delete();
        StudentBadge::whereIn('student_id', $studentIds)->delete();
        StudentDailyActivity::whereIn('student_id', $studentIds)->delete();
        \App\Models\StudentAnalytic::whereIn('student_id', $studentIds)->delete();
        
        $this->command->info('Existing data cleared.');
    }
    
    /**
     * Seed games into the database.
     */
    private function seedGames(): array
    {
        $gamesData = [
            [
                'name' => 'mdas_maze',
                'display_name' => 'MDAS Maze',
                'description' => 'Navigate through the maze by solving MDAS problems',
                'total_levels' => 10
            ],
            [
                'name' => 'factor_pond',
                'display_name' => 'Factor Pond',
                'description' => 'Catch fish with correct factors and multiples',
                'total_levels' => 8
            ],
            [
                'name' => 'geometry_grid',
                'display_name' => 'Geometry Grid',
                'description' => 'Master shapes, angles, and spatial reasoning',
                'total_levels' => 10
            ],
            [
                'name' => 'math_card_match',
                'display_name' => 'Math Card Match',
                'description' => 'Match equivalent expressions and values',
                'total_levels' => 12
            ],
            [
                'name' => 'number_wars',
                'display_name' => 'Number Wars',
                'description' => 'Battle with number operations and comparisons',
                'total_levels' => 15
            ],
            [
                'name' => 'rocket_math',
                'display_name' => 'Rocket Math',
                'description' => 'Launch your rocket by solving math problems quickly',
                'total_levels' => 10
            ],
            [
                'name' => 'the_metric_quest',
                'display_name' => 'The Metric Quest',
                'description' => 'Master metric conversions and measurements',
                'total_levels' => 8
            ],
            [
                'name' => 'time_quest',
                'display_name' => 'Time Quest',
                'description' => 'Master time-telling and time calculations',
                'total_levels' => 10
            ]
        ];
        
        $games = [];
        foreach ($gamesData as $gameData) {
            $games[] = Game::firstOrCreate(
                ['name' => $gameData['name']],
                $gameData
            );
        }
        
        $this->command->info('Seeded ' . count($games) . ' games');
        return $games;
    }
    
    /**
     * Populate a single student with realistic week-long progress.
     */
    private function populateStudentProgress(User $student, array $games, int $studentIndex): void
    {
        // Create unique patterns based on student index
        $baseScore = 60 + ($studentIndex * 2); // Base scores from 60-98
        $activityLevel = match($studentIndex % 4) {
            0 => 'high',      // Very active - plays daily
            1 => 'medium',    // Moderate - plays 5 days
            2 => 'low',       // Casual - plays 3 days
            3 => 'sporadic',  // Inconsistent - plays 2 days
        };
        
        $gamesPlayed = match($activityLevel) {
            'high' => [0, 1, 2, 3, 4],       // Plays 5 games
            'medium' => [0, 1, 2, 3],        // Plays 4 games
            'low' => [0, 1, 2],              // Plays 3 games
            'sporadic' => [0, 1],            // Plays 2 games
        };
        
        // Days active in the past week
        $daysActive = match($activityLevel) {
            'high' => 7,
            'medium' => 5,
            'low' => 3,
            'sporadic' => 2,
        };
        
        $currentStreak = match($activityLevel) {
            'high' => rand(5, 7),
            'medium' => rand(3, 5),
            'low' => rand(1, 3),
            'sporadic' => rand(0, 2),
        };
        
        // Populate daily activity for the past week
        $this->populateDailyActivity($student, $daysActive, $currentStreak, $activityLevel);
        
        // Populate game progress and attempts
        foreach ($gamesPlayed as $gameIndex) {
            $game = $games[$gameIndex];
            $this->populateGameProgress($student, $game, $baseScore, $activityLevel, $studentIndex);
        }
        
        // Award badges based on performance
        $this->populateBadges($student, $activityLevel, $currentStreak, $baseScore);
        
        // Update student analytics
        $this->updateStudentAnalytics($student);
    }
    
    /**
     * Populate daily activity records for a student.
     */
    private function populateDailyActivity(User $student, int $daysActive, int $currentStreak, string $activityLevel): void
    {
        $days = match($activityLevel) {
            'high' => [0, 1, 2, 3, 4, 5, 6],           // Every day
            'medium' => [0, 1, 3, 4, 6],               // 5 days (some gaps)
            'low' => [1, 3, 6],                        // 3 days (larger gaps)
            'sporadic' => [2, 5],                      // 2 random days
        };
        
        foreach ($days as $daysAgo) {
            $date = Carbon::now()->subDays($daysAgo);
            
            StudentDailyActivity::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'activity_date' => $date->toDateString(),
                ],
                [
                    'completed_icebreaker' => rand(0, 10) > 2, // 80% complete icebreaker
                    'icebreaker_correct' => rand(2, 5),
                    'icebreaker_total' => 5,
                    'current_streak' => $currentStreak,
                ]
            );
        }
    }
    
    /**
     * Populate game progress and attempts for a student.
     */
    private function populateGameProgress(User $student, Game $game, int $baseScore, string $activityLevel, int $studentIndex): void
    {
        // Determine how many levels completed
        $levelsCompleted = match($activityLevel) {
            'high' => rand(5, min(8, $game->total_levels)),
            'medium' => rand(3, min(6, $game->total_levels)),
            'low' => rand(2, min(4, $game->total_levels)),
            'sporadic' => rand(1, min(3, $game->total_levels)),
        };
        
        $levelScores = [];
        $allAttempts = [];
        
        // Generate progress for each level
        for ($level = 1; $level <= $levelsCompleted; $level++) {
            // Each level has 1-3 attempts
            $attemptsForLevel = rand(1, 3);
            $levelScore = 0;
            
            for ($attempt = 1; $attempt <= $attemptsForLevel; $attempt++) {
                // Score improves with attempts
                $attemptScore = $baseScore + rand(-10, 20) + ($attempt * 5);
                $attemptScore = min(100, max(40, $attemptScore));
                
                $totalQuestions = rand(8, 12);
                $correctCount = max(1, round($totalQuestions * ($attemptScore / 100)));
                $passed = $attemptScore >= 70;
                
                // Days ago this was played (spread over the week)
                $daysAgo = rand(0, min(6, $level));
                $playedAt = Carbon::now()->subDays($daysAgo)
                    ->setHour(rand(14, 20))
                    ->setMinute(rand(0, 59));
                
                $allAttempts[] = [
                    'student_id' => $student->id,
                    'game_id' => $game->id,
                    'level' => $level,
                    'score' => $attemptScore,
                    'passed' => $passed,
                    'correct_count' => $correctCount,
                    'total_questions' => $totalQuestions,
                    'time_seconds' => rand(120, 300),
                    'questions_data' => null,
                    'played_at' => $playedAt,
                    'created_at' => $playedAt,
                    'updated_at' => $playedAt,
                ];
                
                // Keep best score for this level
                $levelScore = max($levelScore, $attemptScore);
            }
            
            $levelScores[(string)$level] = $levelScore;
        }
        
        // Insert all attempts
        StudentGameAttempt::insert($allAttempts);
        
        // Create or update progress record
        StudentGameProgress::updateOrCreate(
            [
                'student_id' => $student->id,
                'game_id' => $game->id,
            ],
            [
                'current_level' => $levelsCompleted,
                'high_score' => max($levelScores),
                'level_scores' => $levelScores,
            ]
        );
    }
    
    /**
     * Populate badges for a student based on their performance.
     */
    private function populateBadges(User $student, string $activityLevel, int $currentStreak, int $baseScore): void
    {
        $badges = [];
        $now = Carbon::now();
        
        // Streak badges
        if ($currentStreak >= 7) {
            $badges[] = [
                'student_id' => $student->id,
                'badge_type' => 'streak',
                'badge_name' => 'Week Warrior',
                'badge_icon' => '🔥',
                'description' => 'Maintained a 7-day streak',
                'badge_level' => 3,
                'value' => 7,
                'earned_at' => $now->copy()->subDays(rand(0, 2)),
            ];
        } elseif ($currentStreak >= 5) {
            $badges[] = [
                'student_id' => $student->id,
                'badge_type' => 'streak',
                'badge_name' => 'Five-Day Focus',
                'badge_icon' => '⭐',
                'description' => 'Maintained a 5-day streak',
                'badge_level' => 2,
                'value' => 5,
                'earned_at' => $now->copy()->subDays(rand(0, 3)),
            ];
        } elseif ($currentStreak >= 3) {
            $badges[] = [
                'student_id' => $student->id,
                'badge_type' => 'streak',
                'badge_name' => 'Three-Day Triumph',
                'badge_icon' => '✨',
                'description' => 'Maintained a 3-day streak',
                'badge_level' => 1,
                'value' => 3,
                'earned_at' => $now->copy()->subDays(rand(1, 4)),
            ];
        }
        
        // Score badges
        if ($baseScore >= 90) {
            $badges[] = [
                'student_id' => $student->id,
                'badge_type' => 'achievement',
                'badge_name' => 'Perfect Score Master',
                'badge_icon' => '🏆',
                'description' => 'Achieved 90+ average score',
                'badge_level' => 3,
                'value' => $baseScore,
                'earned_at' => $now->copy()->subDays(rand(1, 5)),
            ];
        } elseif ($baseScore >= 80) {
            $badges[] = [
                'student_id' => $student->id,
                'badge_type' => 'achievement',
                'badge_name' => 'High Achiever',
                'badge_icon' => '🎖️',
                'description' => 'Achieved 80+ average score',
                'badge_level' => 2,
                'value' => $baseScore,
                'earned_at' => $now->copy()->subDays(rand(1, 5)),
            ];
        } elseif ($baseScore >= 70) {
            $badges[] = [
                'student_id' => $student->id,
                'badge_type' => 'achievement',
                'badge_name' => 'Rising Star',
                'badge_icon' => '⭐',
                'description' => 'Achieved 70+ average score',
                'badge_level' => 1,
                'value' => $baseScore,
                'earned_at' => $now->copy()->subDays(rand(2, 6)),
            ];
        }
        
        // Activity badges
        if ($activityLevel === 'high') {
            $badges[] = [
                'student_id' => $student->id,
                'badge_type' => 'effort',
                'badge_name' => 'Daily Dedication',
                'badge_icon' => '💪',
                'description' => 'Played every day this week',
                'badge_level' => 3,
                'value' => 7,
                'earned_at' => $now->copy()->subDays(rand(0, 1)),
            ];
        } elseif ($activityLevel === 'medium') {
            $badges[] = [
                'student_id' => $student->id,
                'badge_type' => 'effort',
                'badge_name' => 'Consistent Player',
                'badge_icon' => '🎮',
                'description' => 'Played 5+ days this week',
                'badge_level' => 2,
                'value' => 5,
                'earned_at' => $now->copy()->subDays(rand(1, 3)),
            ];
        }
        
        // Skill badges (random based on games played)
        $skillBadges = [
            ['name' => 'Math Whiz', 'icon' => '🧮', 'description' => 'Mastered MDAS operations'],
            ['name' => 'Factor Expert', 'icon' => '🔢', 'description' => 'Expert at factors and multiples'],
            ['name' => 'Geometry Genius', 'icon' => '📐', 'description' => 'Master of shapes and angles'],
            ['name' => 'Speed Calculator', 'icon' => '⚡', 'description' => 'Lightning-fast math skills'],
        ];
        
        if ($baseScore >= 75 && rand(0, 1)) {
            $skillBadge = $skillBadges[array_rand($skillBadges)];
            $badges[] = [
                'student_id' => $student->id,
                'badge_type' => 'skill',
                'badge_name' => $skillBadge['name'],
                'badge_icon' => $skillBadge['icon'],
                'description' => $skillBadge['description'],
                'badge_level' => rand(1, 2),
                'value' => $baseScore,
                'earned_at' => $now->copy()->subDays(rand(1, 6)),
            ];
        }
        
        // Insert all badges
        foreach ($badges as &$badge) {
            $badge['created_at'] = $badge['earned_at'];
            $badge['updated_at'] = $badge['earned_at'];
        }
        
        if (!empty($badges)) {
            StudentBadge::insert($badges);
        }
    }
    
    /**
     * Update student analytics summary - creates daily analytics records.
     */
    private function updateStudentAnalytics(User $student): void
    {
        // Get all daily activities for this student
        $activities = StudentDailyActivity::where('student_id', $student->id)
            ->orderBy('activity_date', 'asc')
            ->get();
        
        foreach ($activities as $activity) {
            // Get game attempts for this day
            $dayStart = Carbon::parse($activity->activity_date)->startOfDay();
            $dayEnd = Carbon::parse($activity->activity_date)->endOfDay();
            
            $attempts = StudentGameAttempt::where('student_id', $student->id)
                ->whereBetween('played_at', [$dayStart, $dayEnd])
                ->get();
            
            if ($attempts->isEmpty()) {
                continue;
            }
            
            // Calculate stats for the day
            $levelsCompleted = $attempts->where('passed', true)->unique('level')->count();
            $totalScore = $attempts->sum('score');
            $gamesPlayedList = $attempts->pluck('game_id')->unique()->values()->toArray();
            $minutesPlayed = round($attempts->sum('time_seconds') / 60);
            $pointsEarned = $attempts->where('passed', true)->sum('score');
            
            // Create analytics record for this day
            \App\Models\StudentAnalytic::updateOrCreate(
                [
                    'student_id' => $student->id,
                    'date' => $activity->activity_date,
                ],
                [
                    'points_earned' => $pointsEarned,
                    'levels_completed' => $levelsCompleted,
                    'stars_earned' => $levelsCompleted, // 1 star per level completed
                    'minutes_played' => $minutesPlayed,
                    'games_played' => $gamesPlayedList,
                    'total_score' => $totalScore,
                    'current_streak' => $activity->current_streak,
                    'longest_streak' => $activity->current_streak, // Simplified for seeding
                    'hour_of_day' => $attempts->first()->played_at->hour,
                    'day_of_week' => $dayStart->dayOfWeek,
                ]
            );
        }
    }
}
