<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class AdminController extends Controller
{
    public function dashboard()
    {
        $stats = \Illuminate\Support\Facades\Cache::remember('admin_dashboard_stats', 60, function () {
            $sevenDaysAgo = now()->subDays(7);

            $userCounts = \Illuminate\Support\Facades\DB::table('users')
                ->selectRaw("
                    SUM(CASE WHEN role = 'teacher' AND is_approved = false THEN 1 ELSE 0 END) as pending_teachers,
                    SUM(CASE WHEN role = 'teacher' AND is_approved = true THEN 1 ELSE 0 END) as total_teachers,
                    SUM(CASE WHEN role = 'student' THEN 1 ELSE 0 END) as total_students,
                    SUM(CASE WHEN is_active = true AND role IN ('teacher', 'student') THEN 1 ELSE 0 END) as active_users,
                    SUM(CASE WHEN is_active = false AND role IN ('teacher', 'student') THEN 1 ELSE 0 END) as inactive_users,
                    SUM(CASE WHEN role = 'teacher' AND created_at >= ? THEN 1 ELSE 0 END) as recent_teachers,
                    SUM(CASE WHEN role = 'student' AND created_at >= ? THEN 1 ELSE 0 END) as recent_students
                ", [$sevenDaysAgo, $sevenDaysAgo])
                ->first();

            $growthRows = User::whereIn('role', ['teacher', 'student'])
                ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
                ->get(['role', 'created_at']);

            $growthMap = [];
            foreach ($growthRows as $u) {
                $ym = $u->created_at->format('Y-m');
                $growthMap[$ym][$u->role] = ($growthMap[$ym][$u->role] ?? 0) + 1;
            }

            $userGrowth = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = now()->subMonths($i);
                $ym = $month->format('Y-m');
                $userGrowth[] = [
                    'month' => $month->format('M'),
                    'teachers' => $growthMap[$ym]['teacher'] ?? 0,
                    'students' => $growthMap[$ym]['student'] ?? 0,
                ];
            }

            return [
                'pendingTeachers' => (int) ($userCounts->pending_teachers ?? 0),
                'totalTeachers' => (int) ($userCounts->total_teachers ?? 0),
                'totalStudents' => (int) ($userCounts->total_students ?? 0),
                'activeUsers' => (int) ($userCounts->active_users ?? 0),
                'inactiveUsers' => (int) ($userCounts->inactive_users ?? 0),
                'totalClassrooms' => \App\Models\Classroom::count(),
                'totalQuizzes' => \App\Models\Quiz::count(),
                'totalGames' => \App\Models\Game::count(),
                'recentTeachers' => (int) ($userCounts->recent_teachers ?? 0),
                'recentStudents' => (int) ($userCounts->recent_students ?? 0),
                'userGrowth' => $userGrowth,
                'topTeachers' => User::where('role', 'teacher')
                    ->where('is_approved', true)
                    ->withCount('taughtClassrooms')
                    ->orderBy('taught_classrooms_count', 'desc')
                    ->limit(5)
                    ->get(),
                'recentUsers' => User::whereIn('role', ['teacher', 'student'])
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get(),
            ];
        });

        return view('admin.dashboard', $stats);
    }

    public function pendingTeachers()
    {
        $teachers = User::where('role', 'teacher')->where('is_approved', false)->get();
        $pendingCount = $teachers->count();
        return view('admin.pending-teachers', compact('teachers', 'pendingCount'));
    }

    public function approveTeacher($id)
    {
        $teacher = User::findOrFail($id);

        if (!$teacher->email_verified_at) {
            return redirect()->back()->withErrors(['email' => 'This teacher must verify their email before approval.']);
        }

        $teacher->is_approved = true;
        $teacher->approved_at = now(); // Set approval timestamp
        $teacher->save();

        // Send approval email to teacher
        Mail::send([], [], function ($m) use ($teacher) {
            $m->to($teacher->email)
              ->subject('Your EduPlay Teacher Account Has Been Approved!')
              ->html("
                <div style='font-family:Inter,sans-serif;background:#07081a;padding:40px 20px;'>
                  <div style='max-width:500px;margin:0 auto;background:rgba(255,255,255,0.05);border:1px solid rgba(16,185,129,0.3);border-radius:20px;padding:36px;'>
                    <h2 style='color:#34d399;font-size:1.5rem;margin:0 0 12px;'><i style='font-size:2rem;'>✓</i></h2>
                    <h2 style='color:#34d399;font-size:1.4rem;margin:0 0 8px;'>Account Approved!</h2>
                    <p style='color:rgba(255,255,255,0.6);font-size:.9rem;margin:0 0 24px;'>Your teacher account on EduPlay has been approved</p>
                    
                    <div style='background:rgba(16,185,129,0.15);border:1px solid rgba(16,185,129,0.3);border-radius:12px;padding:20px;margin:0 0 24px;'>
                      <p style='color:rgba(255,255,255,0.9);font-size:.95rem;margin:0 0 16px;'><strong>Welcome, {$teacher->name}!</strong></p>
                      <p style='color:rgba(255,255,255,0.8);font-size:.9rem;margin:0 0 16px;'>Your teacher account is now active and ready to use. You can now:</p>
                      <ul style='color:rgba(255,255,255,0.8);font-size:.9rem;margin:0 0 0 20px;padding:0;'>
                        <li style='margin-bottom:8px;'>Create classrooms and manage students</li>
                        <li style='margin-bottom:8px;'>Design engaging quizzes and games</li>
                        <li style='margin-bottom:8px;'>Track student progress and performance</li>
                        <li>Export results and analytics</li>
                      </ul>
                    </div>
                    
                    <a href='" . route('login') . "' style='display:inline-block;background:linear-gradient(135deg,#6366f1,#7c3aed);color:#fff;text-decoration:none;padding:12px 32px;border-radius:10px;font-weight:700;font-size:.95rem;margin:0 0 24px;'>
                      Log In to EduPlay
                    </a>
                    
                    <p style='color:rgba(255,255,255,0.35);font-size:.78rem;margin:16px 0 0;border-top:1px solid rgba(255,255,255,0.1);padding-top:16px;'>
                      If you have any questions, contact our support team at eduplay004@gmail.com
                    </p>
                  </div>
                </div>
              ");
        });

        return redirect()->back()->with('success', 'Teacher approved successfully and approval email sent.');
    }

    public function rejectTeacher($id)
    {
        $teacher = User::findOrFail($id);
        $teacher->delete();

        return redirect()->back()->with('success', 'Teacher registration rejected and removed.');
    }

    public function manageUsers()
    {
        $query = User::whereIn('role', ['teacher', 'student']);
        
        // Filter by role if provided
        if (request()->has('role') && request('role') !== 'all') {
            $query->where('role', request('role'));
        }
        
        // Filter by status if provided
        if (request()->has('status') && request('status') !== 'all') {
            $isActive = request('status') === 'active';
            $query->where('is_active', $isActive);
        }
        
        // Search by name or email
        if (request()->has('search') && request('search') !== '') {
            $search = request('search');
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        
        $users = $query->paginate(20)->withQueryString();
        
        // Count users by role for filter badges
        $teacherCount = User::where('role', 'teacher')->count();
        $studentCount = User::where('role', 'student')->count();
        $totalCount = $teacherCount + $studentCount;
        $pendingCount = User::where('role', 'teacher')->where('is_approved', false)->count();
        
        return view('admin.manage-users', compact('users', 'teacherCount', 'studentCount', 'totalCount', 'pendingCount'));
    }

    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        if ($user->role !== 'admin') {
            $user->delete();
        }
        return redirect()->back()->with('success', 'User deleted');
    }

    public function activateUser($id)
    {
        $user = User::findOrFail($id);
        if ($user->role !== 'admin') {
            $user->is_active = true;
            $user->save();
        }
        return redirect()->back()->with('success', ucfirst($user->role) . ' activated successfully.');
    }

    public function deactivateUser($id)
    {
        $user = User::findOrFail($id);
        if ($user->role !== 'admin') {
            $user->is_active = false;
            $user->save();
        }
        return redirect()->back()->with('success', ucfirst($user->role) . ' deactivated successfully.');
    }
}
