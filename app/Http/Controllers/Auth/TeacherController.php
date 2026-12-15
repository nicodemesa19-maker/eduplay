<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\StudentAnalytic;
use App\Models\User;
use App\Models\Classroom;
use App\Models\StudentGameProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TeacherController extends Controller
{
    public function dashboard(): \Illuminate\View\View
    {
        $classrooms = Classroom::where('teacher_id', auth()->id())
            ->with(['students' => fn($q) => $q->where('role', 'student')])
            ->get();

        $students   = $this->getDashboardStudents($classrooms);
        $progressData = $this->getDashboardProgress($students);
        $activityData = $this->getDashboardActivity($students);
        $games      = Game::orderBy('id')->get(['id', 'name', 'display_name', 'total_levels']);

        return view('teacher.dashboard', compact('classrooms', 'students', 'progressData', 'activityData', 'games'));
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Collection<int, Classroom> $classrooms
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function getDashboardStudents(\Illuminate\Database\Eloquent\Collection $classrooms): \Illuminate\Support\Collection
    {
        return User::where('role', 'student')
            ->where(function($q) use ($classrooms) {
                $q->where('created_by_teacher_id', auth()->id())
                  ->orWhereHas('classrooms', fn($cq) => $cq->whereIn('classroom_id', $classrooms->pluck('id')));
            })
            ->with('classrooms')
            ->get()
            ->map(fn($student) => [
                'id'          => $student->id,
                'name'        => $student->name,
                'grade_level' => $student->grade_level,
                'classrooms'  => $student->classrooms->map(fn($c) => [
                    'id'   => $c->id,
                    'name' => $c->name,
                ])->values()->toArray(),
            ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>> $students
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function getDashboardProgress(\Illuminate\Support\Collection $students): array
    {
        $studentIds = $students->pluck('id')->all();
        if (empty($studentIds)) {
            return [];
        }

        $thresholds = config('scoring.stars');

        $progressByStudent = StudentGameProgress::whereIn('student_id', $studentIds)
            ->with('game')
            ->get()
            ->groupBy('student_id');

        $attemptsByStudent = \App\Models\StudentGameAttempt::whereIn('student_id', $studentIds)
            ->select(
                'student_id',
                'game_id',
                \Illuminate\Support\Facades\DB::raw('COUNT(*) as total_attempts'),
                \Illuminate\Support\Facades\DB::raw('SUM(CASE WHEN passed THEN 1 ELSE 0 END) as passed_attempts')
            )
            ->groupBy('student_id', 'game_id')
            ->get()
            ->groupBy('student_id');

        $progressData = [];
        foreach ($students as $student) {
            $studentId = $student['id'];
            $studentProgress = $progressByStudent->get($studentId, collect());
            $studentAttempts = $attemptsByStudent->get($studentId, collect())->keyBy('game_id');

            $progressData[$studentId] = $studentProgress->map(function ($progress) use ($studentAttempts, $thresholds) {
                $gameId = $progress->game_id;
                $attemptData = $studentAttempts->get($gameId);

                $levelScores = is_array($progress->level_scores)
                    ? $progress->level_scores
                    : (json_decode($progress->level_scores, true) ?? []);

                $bestScore = !empty($levelScores) ? max($levelScores) : 0;
                $stars = 0;
                if ($bestScore >= ($thresholds['three'] ?? 90)) {
                    $stars = 3;
                } elseif ($bestScore >= ($thresholds['two'] ?? 70)) {
                    $stars = 2;
                } elseif ($bestScore >= ($thresholds['one'] ?? 50)) {
                    $stars = 1;
                }

                $accuracy = !empty($levelScores)
                    ? round(array_sum($levelScores) / count($levelScores), 1)
                    : null;

                return [
                    'id'            => $progress->id,
                    'student_id'    => $progress->student_id,
                    'game_id'       => $gameId,
                    'current_level' => $progress->current_level,
                    'high_score'    => $progress->high_score,
                    'best_score'    => $bestScore,
                    'stars'         => $stars,
                    'accuracy'      => $accuracy,
                    'attempts'      => $attemptData->total_attempts ?? 0,
                    'passed'        => $attemptData->passed_attempts ?? 0,
                    'level_scores'  => $progress->level_scores,
                    'game'          => [
                        'id'           => $progress->game->id,
                        'name'         => $progress->game->name,
                        'display_name' => $progress->game->display_name,
                        'total_levels' => $progress->game->total_levels,
                    ],
                    'last_played'   => $progress->updated_at?->toDateTimeString(),
                    'updated_at'    => $progress->updated_at?->toDateTimeString(),
                ];
            })->toArray();
        }

        return $progressData;
    }

    /**
     * Returns 6 weeks of daily activity keyed by student ID.
     *
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>> $students
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, array<string, mixed>>>
     */
    private function getDashboardActivity(\Illuminate\Support\Collection $students): \Illuminate\Support\Collection
    {
        /** @var \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, StudentAnalytic>> $grouped */
        $grouped = StudentAnalytic::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->where('date', '>=', now()->subDays(42)->toDateString())
            ->get(['student_id', 'date', 'levels_completed', 'minutes_played', 'games_played'])
            ->groupBy('student_id');

        return $grouped->map(fn($rows) => $rows->map(fn($r) => [
            'date'             => \Carbon\Carbon::parse($r->date)->toDateString(),
            'levels_completed' => (int) $r->levels_completed,
            'minutes_played'   => (int) $r->minutes_played,
            // games_played is a JSON array of game IDs; derive a numeric count from it
            'games_played'     => is_array($r->games_played) ? count($r->games_played) : 0,
        ])->values());
    }

    /**
     * List all classrooms owned by the teacher.
     */
    public function classrooms()
    {
        $classrooms = Classroom::where('teacher_id', auth()->id())
            ->with(['students' => function($q) {
                $q->where('role', 'student');
            }])
            ->get();
        return view('teacher.classrooms', compact('classrooms'));
    }

    /**
     * List all students managed by the teacher.
     */
    public function students()
    {
        $classrooms = Classroom::where('teacher_id', auth()->id())->get();
        
        $students = User::where('role', 'student')
            ->where(function($q) use ($classrooms) {
                $q->where('created_by_teacher_id', auth()->id())
                  ->orWhereHas('classrooms', function($cq) use ($classrooms) {
                      $cq->whereIn('classroom_id', $classrooms->pluck('id'));
                  });
            })
            ->with('classrooms')
            ->orderBy('name')
            ->get();

        return view('teacher.students', compact('students', 'classrooms'));
    }

    /**
     * Create a new classroom (auto-generates unique class code).
     */
    public function createClassroom(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        
        Classroom::create([
            'teacher_id' => auth()->id(),
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return redirect()->back()->with('success', 'Classroom created! Code generated automatically.');
    }

    /**
     * Show a specific classroom.
     */
    public function showClassroom($id)
    {
        $classroom = Classroom::where('id', $id)
            ->where('teacher_id', auth()->id())
            ->with(['students' => function($q) {
                $q->where('role', 'student');
            }])
            ->firstOrFail();

        // Get students created by this teacher that are NOT already enrolled in ANY classroom
        // First, get all student IDs that are enrolled in ANY classroom
        $enrolledStudentIds = \DB::table('classroom_student')
            ->pluck('student_id')
            ->toArray();
        
        // Convert to integers to ensure type matching
        $enrolledStudentIds = array_map('intval', $enrolledStudentIds);
        
        // Then get available students (only students not enrolled in any classroom)
        $availableStudents = User::where('role', 'student')
            ->where('created_by_teacher_id', auth()->id())
            ->whereNull('archived_at') // Exclude archived students
            ->whereNotIn('id', $enrolledStudentIds)
            ->orderBy('name')
            ->get();

        return view('teacher.view-classroom', compact('classroom', 'availableStudents'));
    }

    /**
     * Delete a classroom.
     */
    public function deleteClassroom($id)
    {
        $classroom = Classroom::where('id', $id)
            ->where('teacher_id', auth()->id())
            ->firstOrFail();

        $classroomName = $classroom->name;

        // Detach all students from this classroom
        $classroom->students()->detach();

        // Delete the classroom
        $classroom->delete();

        return redirect()->route('teacher.classrooms')
            ->with('success', "Classroom \"{$classroomName}\" deleted successfully.");
    }

    /**
     * Join a classroom as a student (teachers can also be students? But here it's for testing).
     */
    public function joinClassroom(Request $request)
    {
        $request->validate(['class_code' => 'required|exists:classrooms,class_code']);
        
        $classroom = Classroom::where('class_code', $request->class_code)->first();
        
        // Check if student already in classroom
        if (!auth()->user()->classrooms()->where('classroom_id', $classroom->id)->exists()) {
            auth()->user()->classrooms()->attach($classroom->id);
        }

        return redirect()->back()->with('success', 'Joined classroom!');
    }

    /**
     * Export student progress data as CSV.
     */
    public function exportProgress(Request $request)
    {
        try {
            // Check if Excel package is available
            if (!class_exists('\Maatwebsite\Excel\Facades\Excel')) {
                \Log::error('Export failed: Excel package not available', [
                    'teacher_id' => auth()->id(),
                ]);
                
                return response()->json([
                    'error' => 'Export feature unavailable',
                    'message' => 'The export functionality is currently unavailable. Please contact support.'
                ], 503);
            }
            
            // Validate inputs
            $validated = $request->validate([
                'start_date' => 'nullable|date|before_or_equal:end_date',
                'end_date' => 'nullable|date|after_or_equal:start_date',
                'classroom_id' => 'nullable|integer|exists:classrooms,id',
            ]);
            
            // Set defaults
            $defaultDays = config('export_progress.default_days', 7);
            $endDate = $validated['end_date'] ?? now();
            $startDate = $validated['start_date'] ?? now()->subDays($defaultDays - 1);
            $classroomId = $validated['classroom_id'] ?? null;
            
            // Convert to Carbon if strings
            $startDate = $startDate instanceof \Carbon\Carbon ? $startDate : \Carbon\Carbon::parse($startDate);
            $endDate = $endDate instanceof \Carbon\Carbon ? $endDate : \Carbon\Carbon::parse($endDate);
            
            // Authorize: If classroom_id specified, verify teacher owns it
            if ($classroomId) {
                $classroom = Classroom::findOrFail($classroomId);
                if ($classroom->teacher_id !== auth()->id()) {
                    abort(403, 'You do not have access to this classroom.');
                }
            }
            
            // Call service to get data
            $service = new \App\Services\ExportProgressService();
            $data = $service->getData(
                auth()->id(),
                $startDate,
                $endDate,
                $classroomId
            );
            
            // Generate filename
            $filename = 'student_progress_' . now()->format('Y-m-d_H-i') . '.xlsx';
            
            // Return Excel download
            return \Maatwebsite\Excel\Facades\Excel::download(
                new \App\Exports\StudentProgressExport($data),
                $filename
            );
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            // Return validation errors
            return back()->withErrors($e->errors())->withInput();
            
        } catch (\Illuminate\Database\QueryException $e) {
            // Log and return user-friendly error
            \Log::error('Export query error', [
                'teacher_id' => auth()->id(),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'error' => 'Export timeout. Please narrow the date range or contact support.',
                'message' => 'The export took too long to complete. Try reducing the date range or filtering to a specific classroom.'
            ], 500);
            
        } catch (\Exception $e) {
            // Log and return generic error
            \Log::error('Export failed', [
                'teacher_id' => auth()->id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            return response()->json([
                'error' => 'Export failed',
                'message' => 'An unexpected error occurred. Please try again or contact support.',
                'details' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Show the standalone Jeopardy Play Page (Game Proper).
     */
    public function jeopardyPlay()
    {
        return view('teacher.jeopardy-play');
    }

    /**
     * Show the Jeopardy Edit Page.
     */
    public function jeopardyEdit()
    {
        return view('teacher.jeopardy-edit');
    }

    // =====================================================================
    // STUDENT MANAGEMENT — Teacher creates/manages student accounts
    // =====================================================================

    /**
     * Create a new student account and enrol them in a classroom.
     * Username = student full name | Password = student ID number.
     */
    public function createStudent(Request $request)
    {
        $request->validate([
            'first_name'        => 'required|string|max:255',
            'middle_name'       => 'nullable|string|max:255',
            'last_name'         => 'required|string|max:255',
            'username'          => 'required|string|max:255|unique:users,username',
            'student_id_number' => 'required|string|max:100|unique:users,student_id_number',
            'grade_level'       => 'required|in:1,2,3,4,5,6',
            'classroom_id'      => 'nullable|exists:classrooms,id',
        ]);

        // Construct full name from individual name fields
        $firstName = trim($request->first_name);
        $middleName = $request->middle_name ? trim($request->middle_name) : null;
        $lastName = trim($request->last_name);
        $username = trim($request->username);
        
        // Build full name: "FirstName MiddleName LastName" or "FirstName LastName"
        $fullName = $firstName . ($middleName ? ' ' . $middleName : '') . ' ' . $lastName;

        // If classroom is selected, ensure it belongs to this teacher
        if ($request->classroom_id) {
            $classroom = Classroom::where('id', $request->classroom_id)
                ->where('teacher_id', auth()->id())
                ->firstOrFail();
        }

        // Create student — username is custom, password is the ID number
        // Students don't need email, only username for login
        $student = User::create([
            'name'                  => $fullName,
            'username'              => $username,
            'first_name'            => $firstName,
            'middle_name'           => $middleName,
            'last_name'             => $lastName,
            'email'                 => null, // Students don't need email
            'password'              => Hash::make(trim($request->student_id_number)),
            'role'                  => 'student',
            'grade_level'           => $request->grade_level,
            'student_id_number'     => trim($request->student_id_number),
            'created_by_teacher_id' => auth()->id(),
            'is_approved'           => true,
            'is_active'             => true,
        ]);

        // Enrol student into the selected classroom (if any)
        if ($request->classroom_id) {
            $student->classrooms()->attach($classroom->id);
            return back()->with('success', "Student \"" . $fullName . "\" created and added to {$classroom->name}. They can log in with username: " . $username);
        }

        return back()->with('success', "Student \"" . $fullName . "\" created without classroom assignment. They can log in with username: " . $username);
    }

    /**
     * Update an existing student account.
     */
    public function updateStudent(Request $request, $id)
    {
        $request->validate([
            'first_name'        => 'required|string|max:255',
            'middle_name'       => 'nullable|string|max:255',
            'last_name'         => 'required|string|max:255',
            'username'          => 'required|string|max:255|unique:users,username,' . $id,
            'student_id_number' => 'required|string|max:100|unique:users,student_id_number,' . $id,
            'grade_level'       => 'required|in:1,2,3,4,5,6',
        ]);

        // Find the student and ensure they belong to this teacher
        $student = $this->findTeacherStudent($id);

        // Construct full name from individual name fields
        $firstName = trim($request->first_name);
        $middleName = $request->middle_name ? trim($request->middle_name) : null;
        $lastName = trim($request->last_name);
        $username = trim($request->username);
        
        // Build full name: "FirstName MiddleName LastName" or "FirstName LastName"
        $fullName = $firstName . ($middleName ? ' ' . $middleName : '') . ' ' . $lastName;

        // Update student information
        $student->update([
            'name'              => $fullName,
            'username'          => $username,
            'first_name'        => $firstName,
            'middle_name'       => $middleName,
            'last_name'         => $lastName,
            'student_id_number' => trim($request->student_id_number),
            'grade_level'       => $request->grade_level,
            // Update password if ID number changed
            'password'          => Hash::make(trim($request->student_id_number)),
        ]);

        return back()->with('success', "Student \"" . $fullName . "\" updated successfully. Username: " . $username . " | Password is their ID number.");
    }

    /**
     * Helper to find a student belonging to this teacher (either created by them or enrolled in their classrooms).
     */
    private function findTeacherStudent($id)
    {
        $teacherClassroomIds = Classroom::where('teacher_id', auth()->id())->pluck('id');

        return User::where('id', $id)
            ->where('role', 'student')
            ->where(function($q) use ($teacherClassroomIds) {
                $q->where('created_by_teacher_id', auth()->id())
                  ->orWhereHas('classrooms', function($cq) use ($teacherClassroomIds) {
                      $cq->whereIn('classroom_id', $teacherClassroomIds);
                  });
            })
            ->firstOrFail();
    }

    /**
     * Delete a student account.
     */
    public function deleteStudent($id)
    {
        $student = $this->findTeacherStudent($id);

        $name = $student->name;

        // Detach from all classrooms first
        $student->classrooms()->detach();

        // Remove game progress records
        StudentGameProgress::where('student_id', $student->id)->delete();

        // Delete user account
        $student->delete();

        return back()->with('success', "Student account \"{$name}\" deleted successfully.");
    }

    /**
     * Reset a student's password back to their ID number.
     */
    public function resetStudentPassword($id)
    {
        $student = $this->findTeacherStudent($id);

        $idNumber = $student->student_id_number ?: '123456';
        $student->password = Hash::make($idNumber);
        $student->save();

        return back()->with('success', "Password for \"{$student->name}\" has been reset to: {$idNumber}");
    }

    /**
     * Toggle student account active/inactive status.
     */
    public function toggleStudentStatus($id)
    {
        $student = $this->findTeacherStudent($id);

        $student->is_active = !$student->is_active;
        $student->save();

        $status = $student->is_active ? 'activated' : 'deactivated';
        
        return back()->with('success', "\"{$student->name}\" has been {$status} successfully.");
    }

    /**
     * Archive a student account (soft delete with archived flag).
     */
    public function archiveStudent($id)
    {
        $student = $this->findTeacherStudent($id);

        // Set is_active to false and add archived_at timestamp
        $student->is_active = false;
        $student->archived_at = now();
        $student->save();

        return back()->with('success', "\"{$student->name}\" has been archived successfully.");
    }

    /**
     * Add multiple students to a classroom.
     */
    public function addStudentsToClassroom(Request $request, $classroomId)
    {
        $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'exists:users,id',
        ]);

        // Ensure classroom belongs to this teacher
        $classroom = Classroom::where('id', $classroomId)
            ->where('teacher_id', auth()->id())
            ->firstOrFail();

        // Get students that are created by this teacher
        $students = User::where('role', 'student')
            ->where('created_by_teacher_id', auth()->id())
            ->whereIn('id', $request->student_ids)
            ->get();

        // Add students to classroom (avoid duplicates)
        $addedCount = 0;
        foreach ($students as $student) {
            if (!$student->classrooms()->where('classroom_id', $classroom->id)->exists()) {
                $student->classrooms()->attach($classroom->id);
                $addedCount++;
            }
        }

        if ($addedCount > 0) {
            return back()->with('success', "{$addedCount} student(s) added to {$classroom->name} successfully.");
        } else {
            return back()->with('error', 'No new students were added. They may already be in this classroom.');
        }
    }

    public function removeStudentFromClassroom($classroomId, $studentId)
    {
        // Ensure classroom belongs to this teacher
        $classroom = Classroom::where('id', $classroomId)
            ->where('teacher_id', auth()->id())
            ->firstOrFail();

        // Find the student
        $student = User::where('id', $studentId)
            ->where('role', 'student')
            ->firstOrFail();

        // Check if student is in this classroom
        if ($student->classrooms()->where('classroom_id', $classroom->id)->exists()) {
            // Remove student from classroom
            $student->classrooms()->detach($classroom->id);
            
            return back()->with('success', "\"{$student->name}\" has been removed from {$classroom->name}.");
        }

        return back()->with('error', 'Student is not in this classroom.');
    }

    /**
     * Move a student to a different classroom.
     */
    public function moveStudent(Request $request, $id)
    {
        $request->validate(['classroom_id' => 'required|exists:classrooms,id']);

        $student = $this->findTeacherStudent($id);

        // Ensure target classroom belongs to this teacher
        $newClassroom = Classroom::where('id', $request->classroom_id)
            ->where('teacher_id', auth()->id())
            ->firstOrFail();

        // Detach from all this teacher's classrooms then attach to new one
        $teacherClassroomIds = Classroom::where('teacher_id', auth()->id())->pluck('id');
        $student->classrooms()->detach($teacherClassroomIds);
        $student->classrooms()->attach($newClassroom->id);

        return back()->with('success', "{$student->name} moved to {$newClassroom->name}.");
    }

    /**
     * API endpoint: return student progress as JSON for real-time dashboard polling.
     */
    public function progressApi()
    {
        $classrooms = Classroom::where('teacher_id', auth()->id())->pluck('id');

        $students = User::where('role', 'student')
            ->where(function($q) use ($classrooms) {
                $q->where('created_by_teacher_id', auth()->id())
                  ->orWhereHas('classrooms', function($cq) use ($classrooms) {
                      $cq->whereIn('classroom_id', $classrooms);
                  });
            })
            ->with(['gameProgress.game', 'classrooms'])
            ->get();

        $rows = [];
        foreach ($students as $student) {
            if ($student->gameProgress->isEmpty()) {
                $rows[] = [
                    'student_name'  => $student->name,
                    'student_init'  => strtoupper(substr($student->name, 0, 1)),
                    'classroom'     => $student->classrooms->pluck('name')->first() ?? '—',
                    'game'          => null,
                    'level'         => 0,
                    'total_levels'  => 0,
                    'high_score'    => 0,
                    'best_score'    => 0,
                    'stars'         => 0,
                    'accuracy'      => null,
                    'level_scores'  => [],
                    'last_played'   => null,
                ];
            } else {
                // Get all metrics for this student once
                $scoreService = new \App\Services\StudentScoreService();
                $bestScores = $scoreService->getBestScoresPerGame($student->id);
                $stars = $scoreService->getStarsPerGame($student->id);
                
                foreach ($student->gameProgress as $prog) {
                    $gameId = $prog->game_id;
                    
                    // Extract data for this specific game
                    $bestScoreData = $bestScores->get($gameId);
                    $starData = $stars->get($gameId);
                    
                    // Calculate accuracy from level_scores (fallback)
                    $levelScores = is_array($prog->level_scores) 
                        ? $prog->level_scores 
                        : (json_decode($prog->level_scores, true) ?? []);
                    $accuracy = !empty($levelScores) 
                        ? round(array_sum($levelScores) / count($levelScores), 1) 
                        : null;
                    
                    $rows[] = [
                        'student_name'  => $student->name,
                        'student_init'  => strtoupper(substr($student->name, 0, 1)),
                        'classroom'     => $student->classrooms->pluck('name')->first() ?? '—',
                        'game'          => $prog->game->display_name ?? $prog->game->name,
                        'game_slug'     => $prog->game->name,
                        'level'         => $prog->current_level,
                        'total_levels'  => $prog->game->total_levels ?? 15,
                        'high_score'    => $prog->high_score,
                        'best_score'    => $bestScoreData['best_score'] ?? 0,
                        'stars'         => $starData['stars'] ?? 0,
                        'accuracy'      => $accuracy,
                        'level_scores'  => $prog->level_scores ?? [],
                        'last_played'   => $prog->updated_at?->diffForHumans(),
                    ];
                }
            }
        }

        return response()->json([
            'rows'       => $rows,
            'updated_at' => now()->format('M d, Y h:i:s A'),
        ]);
    }

    /**
     * API endpoint: Get server-computed student metrics.
     * Returns consistent calculations used by both dashboard and exports.
     */
    public function getStudentMetrics(Request $request)
    {
        $classrooms = Classroom::where('teacher_id', auth()->id())->get();
        $students = $this->getDashboardStudents($classrooms);
        
        // Apply filters
        if ($request->filled('grade')) {
            $students = $students->filter(fn($s) => (string)($s['grade_level'] ?? '') === $request->grade);
        }
        
        if ($request->filled('section')) {
            $students = $students->filter(fn($s) => 
                collect($s['classrooms'])->contains('id', (int)$request->section)
            );
        }
        
        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $students = $students->filter(fn($s) => 
                str_contains(strtolower($s['name']), $search)
            );
        }
        
        // Get metrics service
        $metricsService = app(\App\Services\AnalyticsMetricsService::class);
        $referenceDate = now()->setTimezone(config('analytics.school_timezone'));
        
        // Compute metrics for each student
        $data = $students->map(function($studentData) use ($metricsService, $referenceDate) {
            $student = User::find($studentData['id']);
            
            if (!$student) {
                return null;
            }
            
            $metrics = $metricsService->computeStudentMetrics($student, $referenceDate);
            
            return [
                'id' => $student->id,
                'name' => $student->name,
                'grade_level' => $student->grade_level,
                'classrooms' => $studentData['classrooms'],
                'metrics' => $metrics,
            ];
        })->filter()->values();
        
        return response()->json([
            'students' => $data,
            'reference_date' => $referenceDate->toDateString(),
            'config' => config('analytics.thresholds'),
        ]);
    }

    /**
     * Test endpoint: Get metrics for a single student.
     * Easier to test than full API endpoint.
     */
    public function testSingleStudentMetrics(int $studentId)
    {
        $student = User::find($studentId);
        
        if (!$student) {
            return response()->json(['error' => 'Student not found'], 404);
        }
        
        // Verify student belongs to teacher
        $hasAccess = $student->created_by_teacher_id === auth()->id() 
            || $student->classrooms()->whereHas('classroom', fn($q) => 
                $q->where('teacher_id', auth()->id())
            )->exists();
        
        if (!$hasAccess) {
            return response()->json(['error' => 'Access denied'], 403);
        }
        
        $metricsService = app(\App\Services\AnalyticsMetricsService::class);
        $referenceDate = now()->setTimezone(config('analytics.school_timezone'));
        
        $metrics = $metricsService->computeStudentMetrics($student, $referenceDate);
        
        return response()->json([
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'grade_level' => $student->grade_level,
            ],
            'metrics' => $metrics,
            'reference_date' => $referenceDate->toDateString(),
            'config' => config('analytics.thresholds'),
        ]);
    }
}
