<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class NotificationsSeeder extends Seeder
{
    /**
     * Seed sample notifications for all users with randomized content.
     */
    public function run(): void
    {
        $this->command->info('Starting to seed notifications...');

        // Student notification templates
        $studentNotifications = [
            ['type' => 'achievement', 'title' => '🏆 New Badge Earned!', 'message' => 'You earned the "Quick Thinker" badge for completing 5 levels in under 2 minutes!', 'icon' => '🏆', 'link' => '/student/badges'],
            ['type' => 'achievement', 'title' => '⭐ Level Up!', 'message' => 'Congratulations! You reached Level 10. Keep up the great work!', 'icon' => '⭐', 'link' => '/student/dashboard'],
            ['type' => 'success', 'title' => '🎯 Perfect Score!', 'message' => 'Amazing! You scored 100% on Math Card Match Level 5!', 'icon' => '🎯', 'link' => '/games/math_card_match'],
            ['type' => 'info', 'title' => '📚 New Game Available', 'message' => 'Check out the new Geometry Grid game! It has 15 exciting levels.', 'icon' => '🎮', 'link' => '/student/games'],
            ['type' => 'achievement', 'title' => '🔥 Week Warrior!', 'message' => 'You played 7 days in a row! Your streak is on fire!', 'icon' => '🔥', 'link' => '/student/stats'],
            ['type' => 'success', 'title' => '🌟 High Score!', 'message' => 'You set a new personal record with 850 points in Number Wars!', 'icon' => '🌟', 'link' => '/games/number_wars'],
            ['type' => 'info', 'title' => '👋 Welcome Back!', 'message' => 'Ready for another adventure? Try beating your best score!', 'icon' => '👋', 'link' => '/student/dashboard'],
            ['type' => 'achievement', 'title' => '💪 Persistent Player', 'message' => 'You completed 20 game sessions this month. Keep it up!', 'icon' => '💪', 'link' => '/student/stats'],
            ['type' => 'warning', 'title' => '⏰ Daily Challenge', 'message' => 'Don\'t forget to complete today\'s math challenge before midnight!', 'icon' => '⏰', 'link' => '/student/dashboard'],
            ['type' => 'success', 'title' => '🎓 Level Completed!', 'message' => 'You finished all levels in Factor Pond! Ready for a new challenge?', 'icon' => '🎓', 'link' => '/games/factor_pond'],
        ];

        // Teacher notification templates
        $teacherNotifications = [
            ['type' => 'info', 'title' => '👥 New Student Enrolled', 'message' => 'A new student has joined your Grade 5 classroom.', 'icon' => '👥', 'link' => '/teacher/students'],
            ['type' => 'success', 'title' => '📊 Class Achievement!', 'message' => 'Your class completed 500 total game levels this week!', 'icon' => '📊', 'link' => '/teacher/dashboard'],
            ['type' => 'info', 'title' => '📝 Student Progress', 'message' => 'Miguel Santos has improved their average score by 25% this week!', 'icon' => '📝', 'link' => '/teacher/students'],
            ['type' => 'achievement', 'title' => '🏅 Top Performer', 'message' => 'Sofia Cruz scored 100% on 3 consecutive games!', 'icon' => '🏅', 'link' => '/teacher/students'],
            ['type' => 'warning', 'title' => '⚠️ Student Inactive', 'message' => 'Noah Aquino hasn\'t logged in for 7 days. Consider checking in!', 'icon' => '⚠️', 'link' => '/teacher/students'],
            ['type' => 'info', 'title' => '📚 New Quiz Created', 'message' => 'Your "Multiplication Mastery" quiz has been published successfully.', 'icon' => '📚', 'link' => '/teacher/quizzes'],
            ['type' => 'success', 'title' => '🎯 Class Milestone', 'message' => 'Your class has earned 50 total badges this month!', 'icon' => '🎯', 'link' => '/teacher/classroom'],
            ['type' => 'info', 'title' => '👨‍🎓 Student Request', 'message' => 'Emma Gonzales requested help with Level 8 of Rocket Math.', 'icon' => '👨‍🎓', 'link' => '/teacher/students'],
            ['type' => 'achievement', 'title' => '⭐ Perfect Week', 'message' => '15 students completed all assignments this week!', 'icon' => '⭐', 'link' => '/teacher/dashboard'],
            ['type' => 'info', 'title' => '📈 Weekly Report', 'message' => 'Your weekly class analytics report is now available.', 'icon' => '📈', 'link' => '/teacher/reports'],
        ];

        // Admin notification templates
        $adminNotifications = [
            ['type' => 'info', 'title' => '👨‍🏫 New Teacher Registration', 'message' => 'A new teacher account is pending approval.', 'icon' => '👨‍🏫', 'link' => '/admin/pending-teachers'],
            ['type' => 'success', 'title' => '📊 System Update', 'message' => 'All game servers are running smoothly with 99.9% uptime.', 'icon' => '📊', 'link' => '/admin/dashboard'],
            ['type' => 'achievement', 'title' => '🎉 Milestone Reached', 'message' => 'EduPlay now has 100 active students across all grades!', 'icon' => '🎉', 'link' => '/admin/manage-users'],
            ['type' => 'warning', 'title' => '⚠️ Account Review', 'message' => 'Multiple failed login attempts detected on a teacher account.', 'icon' => '⚠️', 'link' => '/admin/manage-users'],
            ['type' => 'info', 'title' => '🔧 Maintenance Scheduled', 'message' => 'System maintenance is scheduled for this weekend (2 hours).', 'icon' => '🔧', 'link' => '/admin/dashboard'],
            ['type' => 'success', 'title' => '✅ Backup Complete', 'message' => 'Daily database backup completed successfully.', 'icon' => '✅', 'link' => '/admin/dashboard'],
            ['type' => 'info', 'title' => '📧 Teacher Approved', 'message' => 'You approved the account for Cassandra Moon.', 'icon' => '📧', 'link' => '/admin/manage-users'],
            ['type' => 'achievement', 'title' => '🏆 Usage Record', 'message' => 'Students logged 1,000 hours of learning time this month!', 'icon' => '🏆', 'link' => '/admin/dashboard'],
            ['type' => 'warning', 'title' => '🔒 Security Alert', 'message' => 'Password policies have been updated. Review changes.', 'icon' => '🔒', 'link' => '/admin/settings'],
            ['type' => 'info', 'title' => '📱 New Feature', 'message' => 'Mobile responsive design updates are now live!', 'icon' => '📱', 'link' => '/admin/dashboard'],
        ];

        // Get all users
        $students = User::where('role', 'student')->get();
        $teachers = User::where('role', 'teacher')->get();
        $admins = User::where('role', 'admin')->get();

        $totalCreated = 0;

        // Seed notifications for students
        foreach ($students as $student) {
            // Each student gets 3-7 random notifications
            $count = rand(3, 7);
            $selectedNotifs = collect($studentNotifications)->random(min($count, count($studentNotifications)));
            
            foreach ($selectedNotifs as $index => $notif) {
                // Randomize creation time (last 14 days)
                $createdAt = Carbon::now()->subDays(rand(0, 14))->subHours(rand(0, 23));
                
                // 60% chance of being read
                $readAt = (rand(1, 100) <= 60) ? $createdAt->copy()->addHours(rand(1, 48)) : null;
                
                Notification::create([
                    'user_id' => $student->id,
                    'type' => $notif['type'],
                    'title' => $notif['title'],
                    'message' => $notif['message'],
                    'icon' => $notif['icon'],
                    'link' => $notif['link'],
                    'read_at' => $readAt,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                
                $totalCreated++;
            }
        }

        $this->command->info("Created notifications for {$students->count()} students");

        // Seed notifications for teachers
        foreach ($teachers as $teacher) {
            // Each teacher gets 4-8 random notifications
            $count = rand(4, 8);
            $selectedNotifs = collect($teacherNotifications)->random(min($count, count($teacherNotifications)));
            
            foreach ($selectedNotifs as $index => $notif) {
                $createdAt = Carbon::now()->subDays(rand(0, 14))->subHours(rand(0, 23));
                $readAt = (rand(1, 100) <= 50) ? $createdAt->copy()->addHours(rand(1, 48)) : null;
                
                Notification::create([
                    'user_id' => $teacher->id,
                    'type' => $notif['type'],
                    'title' => $notif['title'],
                    'message' => $notif['message'],
                    'icon' => $notif['icon'],
                    'link' => $notif['link'],
                    'read_at' => $readAt,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                
                $totalCreated++;
            }
        }

        $this->command->info("Created notifications for {$teachers->count()} teachers");

        // Seed notifications for admins
        foreach ($admins as $admin) {
            // Each admin gets 5-10 random notifications
            $count = rand(5, 10);
            $selectedNotifs = collect($adminNotifications)->random(min($count, count($adminNotifications)));
            
            foreach ($selectedNotifs as $index => $notif) {
                $createdAt = Carbon::now()->subDays(rand(0, 14))->subHours(rand(0, 23));
                $readAt = (rand(1, 100) <= 40) ? $createdAt->copy()->addHours(rand(1, 48)) : null;
                
                Notification::create([
                    'user_id' => $admin->id,
                    'type' => $notif['type'],
                    'title' => $notif['title'],
                    'message' => $notif['message'],
                    'icon' => $notif['icon'],
                    'link' => $notif['link'],
                    'read_at' => $readAt,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                
                $totalCreated++;
            }
        }

        $this->command->info("Created notifications for {$admins->count()} admins");

        $this->command->newLine();
        $this->command->info("✓ Successfully created {$totalCreated} total notifications!");
    }
}
