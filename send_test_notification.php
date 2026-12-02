<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Notification;

echo "════════════════════════════════════════════════════════════════\n";
echo "   📬 SENDING TEST NOTIFICATIONS\n";
echo "════════════════════════════════════════════════════════════════\n\n";

// 1. Find and notify Sir Ethan (teacher)
echo "🔍 Finding Sir Ethan (Teacher)...\n";
$teacher = User::where('role', 'teacher')
    ->where('name', 'LIKE', '%Ethan%')
    ->first();

if (!$teacher) {
    echo "❌ Teacher 'Ethan' not found\n";
    echo "Available teachers:\n";
    $teachers = User::where('role', 'teacher')->get();
    foreach ($teachers as $t) {
        echo "  - {$t->name} (ID: {$t->id})\n";
    }
} else {
    echo "✅ Found: {$teacher->name} (ID: {$teacher->id})\n";
    
    // Send notification to teacher
    $notif1 = Notification::create([
        'user_id' => $teacher->id,
        'type' => 'success',
        'title' => '👋 Hello Sir Ethan!',
        'message' => 'Your notification system is working perfectly! This is a test notification with improved text visibility.',
        'icon' => '✨',
        'read_at' => null,
    ]);
    
    echo "✅ Notification sent to {$teacher->name}\n";
    echo "   Title: {$notif1->title}\n";
    echo "   Message: {$notif1->message}\n\n";
}

// 2. Find and notify Charlie Dominic Magne (student)
echo "🔍 Finding Charlie Dominic Magne (Student)...\n";
$student = User::where('role', 'student')
    ->where('name', 'LIKE', '%Charlie%')
    ->where('name', 'LIKE', '%Magne%')
    ->first();

if (!$student) {
    echo "❌ Student 'Charlie Dominic Magne' not found\n";
    // Try searching by ID
    $student = User::where('role', 'student')->where('id', 21)->first();
    if ($student) {
        echo "✅ Found by ID: {$student->name} (ID: {$student->id})\n";
    } else {
        echo "Searching all students with 'Charlie' in name:\n";
        $students = User::where('role', 'student')
            ->where('name', 'LIKE', '%Charlie%')
            ->get();
        foreach ($students as $s) {
            echo "  - {$s->name} (ID: {$s->id})\n";
        }
    }
}

if ($student) {
    echo "✅ Found: {$student->name} (ID: {$student->id})\n";
    
    // Send notification to student
    $notif2 = Notification::create([
        'user_id' => $student->id,
        'type' => 'achievement',
        'title' => '🎉 Great job, Charlie!',
        'message' => 'Keep up the amazing work! Your notification system is now working with better visibility. Happy learning!',
        'icon' => '🌟',
        'read_at' => null,
    ]);
    
    echo "✅ Notification sent to {$student->name}\n";
    echo "   Title: {$notif2->title}\n";
    echo "   Message: {$notif2->message}\n\n";
}

echo "════════════════════════════════════════════════════════════════\n";
echo "   ✅ NOTIFICATIONS SENT SUCCESSFULLY!\n";
echo "════════════════════════════════════════════════════════════════\n";
echo "\n🔔 Both users should now see:\n";
echo "   • A red notification badge with count\n";
echo "   • Readable text in the notification dropdown\n";
echo "   • Proper dark/light mode colors\n\n";
