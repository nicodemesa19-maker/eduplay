<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Console\Command;
use Carbon\Carbon;

class SendDailyStudentEncouragement extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'students:send-daily-encouragement';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send daily encouragement and reminder notifications to students';

    /**
     * Array of encouraging messages
     */
    protected $encouragementMessages = [
        [
            'title' => '🌟 Ready to Learn Today?',
            'message' => 'Your math adventure awaits! Try a new game and discover something amazing today.',
        ],
        [
            'title' => '🎯 You\'re Doing Great!',
            'message' => 'Keep up the excellent work! Just 10 minutes of practice today will help you level up.',
        ],
        [
            'title' => '🚀 Let\'s Make Today Count!',
            'message' => 'Every game you play makes you smarter. Ready to challenge yourself today?',
        ],
        [
            'title' => '⭐ Time to Shine!',
            'message' => 'Your brain is a muscle - exercise it today with some fun math games!',
        ],
        [
            'title' => '🎮 Game Time!',
            'message' => 'Learning is more fun when it\'s a game! Which challenge will you tackle today?',
        ],
        [
            'title' => '💪 You Got This!',
            'message' => 'Even superheroes practice every day. Ready to be a math hero today?',
        ],
        [
            'title' => '🌈 New Day, New Progress!',
            'message' => 'Every small step counts! Play a game today and watch your skills grow.',
        ],
        [
            'title' => '🏆 Build Your Streak!',
            'message' => 'Consistency is key to success. Keep your learning streak alive today!',
        ],
    ];

    protected $reminderMessages = [
        [
            'title' => '📚 Don\'t Forget to Practice!',
            'message' => 'You haven\'t played today yet. Just 5 minutes can make a big difference!',
        ],
        [
            'title' => '🎯 Miss Me?',
            'message' => 'Your math games are waiting for you! Come back and continue your progress.',
        ],
        [
            'title' => '⏰ Reminder: Play & Learn!',
            'message' => 'Don\'t let the day end without some fun learning. Jump into a quick game!',
        ],
    ];

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::today();
        $encouragementCount = 0;
        $reminderCount = 0;
        $skippedCount = 0;

        $this->info('🚀 Starting daily encouragement notifications...');

        // Get active students (simplified query)
        $students = User::where('role', 'student')
            ->where('is_active', true)
            ->whereNull('archived_at')
            ->select('id', 'name')
            ->get();

        $this->info("Found {$students->count()} active students");

        foreach ($students as $student) {
            try {
                // Check if student already has a notification today (simplified)
                $hasNotificationToday = Notification::where('user_id', $student->id)
                    ->where('type', 'daily_encouragement')
                    ->whereDate('created_at', $today)
                    ->exists();

                if ($hasNotificationToday) {
                    $skippedCount++;
                    continue;
                }

                // Randomly choose between encouragement and reminder
                $hour = Carbon::now()->hour;
                if ($hour >= 14) {
                    // Afternoon: Send reminder
                    $message = $this->reminderMessages[array_rand($this->reminderMessages)];
                    $reminderCount++;
                } else {
                    // Morning: Send encouragement
                    $message = $this->encouragementMessages[array_rand($this->encouragementMessages)];
                    $encouragementCount++;
                }

                // Create notification
                Notification::create([
                    'user_id' => $student->id,
                    'type' => 'daily_encouragement',
                    'title' => $message['title'],
                    'message' => $message['message'],
                    'read_at' => null,
                ]);

                $this->info("✓ Sent to: {$student->name}");

            } catch (\Exception $e) {
                $this->error("✗ Failed for {$student->name}: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("✅ Daily notifications sent!");
        $this->info("📊 Encouragements: {$encouragementCount}");
        $this->info("⏰ Reminders: {$reminderCount}");
        $this->info("⏭️  Skipped (already sent): {$skippedCount}");
        $this->info("📈 Total processed: " . ($encouragementCount + $reminderCount + $skippedCount));

        return Command::SUCCESS;
    }
}
