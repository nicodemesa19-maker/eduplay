<?php

/**
 * EMERGENCY DATA RESTORE SCRIPT
 * 
 * Run this immediately after data loss to restore essential users:
 * php EMERGENCY_DATA_RESTORE.php
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Classroom;
use Illuminate\Support\Facades\Hash;

echo "\n🚨 EMERGENCY DATA RESTORE STARTING...\n\n";

// 1. Create Admin
$admin = User::firstOrCreate(
    ['email' => 'admin@eduplay.com'],
    [
        'name' => 'EduPlay Admin',
        'password' => Hash::make('admin123'),
        'role' => 'admin',
        'is_approved' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]
);
echo "✅ Admin created: admin@eduplay.com / admin123\n";

// 2. Create Teacher
$teacher = User::firstOrCreate(
    ['email' => 'demesanick72@gmail.com'],
    [
        'name' => 'Nick De Mesa',
        'password' => Hash::make('Ethan_1109'),
        'role' => 'teacher',
        'is_approved' => true,
        'is_active' => true,
        'email_verified_at' => now(),
    ]
);
echo "✅ Teacher created: demesanick72@gmail.com / Ethan_1109\n";

// 3. Create Classroom
$classroom = Classroom::firstOrCreate(
    ['class_code' => 'GRADE4DM'],
    [
        'teacher_id' => $teacher->id,
        'name' => 'Grade 4 - De Mesa',
        'description' => 'Emergency restored classroom',
    ]
);
echo "✅ Classroom created: {$classroom->name} (Code: {$classroom->class_code})\n";

// 4. Create 5 Sample Students
$students = [
    ['Emma Gonzales', 'emma.gonzales', '2024-001'],
    ['Miguel Reyes', 'miguel.reyes', '2024-002'],
    ['Sofia Cruz', 'sofia.cruz', '2024-003'],
    ['Liam Fernandez', 'liam.fernandez', '2024-004'],
    ['Mia Ramos', 'mia.ramos', '2024-005'],
];

foreach ($students as $index => [$name, $username, $password]) {
    $student = User::firstOrCreate(
        ['username' => $username],
        [
            'name' => $name,
            'password' => Hash::make($password),
            'role' => 'student',
            'is_approved' => true,
            'is_active' => true,
            'created_by_teacher_id' => $teacher->id,
        ]
    );
    
    // Enroll in classroom
    if (!$classroom->students()->where('student_id', $student->id)->exists()) {
        $classroom->students()->attach($student->id);
    }
    
    echo "✅ Student " . ($index + 1) . ": $username / $password\n";
}

echo "\n✅ EMERGENCY RESTORE COMPLETE!\n";
echo "\n📋 LOGIN CREDENTIALS:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "ADMIN:   admin@eduplay.com / admin123\n";
echo "TEACHER: demesanick72@gmail.com / Ethan_1109\n";
echo "STUDENTS: Use usernames above with their passwords\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
