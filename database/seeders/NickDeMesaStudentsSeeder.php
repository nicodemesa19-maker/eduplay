<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Classroom;
use Illuminate\Support\Facades\Hash;

class NickDeMesaStudentsSeeder extends Seeder
{
    /**
     * Run the database seeder.
     * Creates teacher Nick De Mesa with a classroom and 20 Grade 4 students
     */
    public function run(): void
    {
        // Find or create teacher Nick De Mesa
        $teacher = User::where('role', 'teacher')
            ->where(function($query) {
                $query->where('name', 'like', '%Nick%Mesa%')
                      ->orWhere('email', 'nick.demesa@eduplay.com');
            })
            ->first();

        if (!$teacher) {
            $this->command->info('Creating teacher Nick De Mesa...');
            $teacher = User::create([
                'name' => 'Nick De Mesa',
                'first_name' => 'Nick',
                'last_name' => 'De Mesa',
                'username' => 'nick.demesa',
                'email' => 'nick.demesa@eduplay.com',
                'password' => Hash::make('teacher123'),
                'role' => 'teacher',
                'is_approved' => true,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $this->command->info("✓ Created teacher: {$teacher->name} (ID: {$teacher->id})");
        } else {
            $this->command->info("✓ Found teacher: {$teacher->name} (ID: {$teacher->id})");
        }

        // Create classroom for this teacher
        $classroom = Classroom::firstOrCreate(
            [
                'teacher_id' => $teacher->id,
                'name' => 'Grade 4 - De Mesa',
            ],
            [
                'class_code' => 'DEMESA4-' . strtoupper(substr(uniqid(), -6)),
            ]
        );
        $this->command->info("✓ Classroom: {$classroom->name} (Code: {$classroom->class_code})");

        $gradeLevel = 4;
        
        $students = [
            ['first_name' => 'Miguel', 'middle_name' => 'Santos', 'last_name' => 'Reyes', 'student_id' => '2024-001'],
            ['first_name' => 'Sofia', 'middle_name' => 'Maria', 'last_name' => 'Cruz', 'student_id' => '2024-002'],
            ['first_name' => 'Gabriel', 'middle_name' => 'Jose', 'last_name' => 'Torres', 'student_id' => '2024-003'],
            ['first_name' => 'Isabella', 'middle_name' => 'Grace', 'last_name' => 'Flores', 'student_id' => '2024-004'],
            ['first_name' => 'Lucas', 'middle_name' => 'Antonio', 'last_name' => 'Mendoza', 'student_id' => '2024-005'],
            ['first_name' => 'Mia', 'middle_name' => 'Angela', 'last_name' => 'Ramos', 'student_id' => '2024-006'],
            ['first_name' => 'Elijah', 'middle_name' => 'Miguel', 'last_name' => 'Santos', 'student_id' => '2024-007'],
            ['first_name' => 'Camila', 'middle_name' => 'Rosa', 'last_name' => 'Garcia', 'student_id' => '2024-008'],
            ['first_name' => 'Mateo', 'middle_name' => 'Luis', 'last_name' => 'Dela Cruz', 'student_id' => '2024-009'],
            ['first_name' => 'Emma', 'middle_name' => 'Victoria', 'last_name' => 'Gonzales', 'student_id' => '2024-010'],
            ['first_name' => 'Noah', 'middle_name' => 'Daniel', 'last_name' => 'Aquino', 'student_id' => '2024-011'],
            ['first_name' => 'Olivia', 'middle_name' => 'Mae', 'last_name' => 'Villanueva', 'student_id' => '2024-012'],
            ['first_name' => 'Liam', 'middle_name' => 'Carlos', 'last_name' => 'Fernandez', 'student_id' => '2024-013'],
            ['first_name' => 'Ava', 'middle_name' => 'Sophia', 'last_name' => 'Castillo', 'student_id' => '2024-014'],
            ['first_name' => 'Ethan', 'middle_name' => 'Rafael', 'last_name' => 'Morales', 'student_id' => '2024-015'],
            ['first_name' => 'Charlotte', 'middle_name' => 'Isabel', 'last_name' => 'Rivera', 'student_id' => '2024-016'],
            ['first_name' => 'James', 'middle_name' => 'Alexander', 'last_name' => 'Velasco', 'student_id' => '2024-017'],
            ['first_name' => 'Amelia', 'middle_name' => 'Claire', 'last_name' => 'Diaz', 'student_id' => '2024-018'],
            ['first_name' => 'Benjamin', 'middle_name' => 'Marco', 'last_name' => 'Ponce', 'student_id' => '2024-019'],
            ['first_name' => 'Harper', 'middle_name' => 'Nicole', 'last_name' => 'Salazar', 'student_id' => '2024-020'],
        ];

        $createdCount = 0;
        foreach ($students as $studentData) {
            $firstName = $studentData['first_name'];
            $middleName = $studentData['middle_name'];
            $lastName = $studentData['last_name'];
            $studentId = $studentData['student_id'];
            
            // Username: First name + Last name (without middle name)
            $username = $firstName . ' ' . $lastName;
            
            // Build full name (with middle name)
            $fullName = $firstName . ' ' . $middleName . ' ' . $lastName;
            
            // Check if username already exists
            if (User::where('username', $username)->exists()) {
                $this->command->warn("  ⊗ Username {$username} already exists, skipping...");
                continue;
            }
            
            // Create student account
            $student = User::create([
                'name' => $fullName,
                'username' => $username,
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'email' => null, // Students don't need email
                'password' => Hash::make($studentId), // Password is their student ID
                'role' => 'student',
                'grade_level' => $gradeLevel,
                'student_id_number' => $studentId,
                'created_by_teacher_id' => $teacher->id,
                'is_approved' => true,
                'is_active' => true,
            ]);
            
            // Enroll student in classroom
            $classroom->students()->attach($student->id);
            
            $createdCount++;
            $this->command->info("  ✓ Created: {$fullName} (username: {$username}, password: {$studentId})");
        }
        
        $this->command->info("\n✅ Successfully created {$createdCount} Grade 4 students under teacher Nick De Mesa");
        $this->command->info("📧 Teacher login: nick.demesa@eduplay.com / teacher123");
        $this->command->info("🏫 Classroom: {$classroom->name} (Code: {$classroom->class_code})");
    }
}
