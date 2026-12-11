<?php

namespace App\Http\Controllers;

use App\Models\ProfileChangeLog;
use App\Models\TeacherNotification;
use App\Models\User;
use App\Rules\ProfanityFilterRule;
use App\Rules\UsernameRateLimitRule;
use App\Services\SupabaseStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Carbon\Carbon;

class StudentProfileController extends Controller
{
    /**
     * Math topics available for selection
     */
    private const MATH_TOPICS = [
        'Addition & Subtraction',
        'Multiplication & Division',
        'Fractions & Decimals',
        'Geometry & Shapes',
        'Measurement & Time',
        'Patterns & Sequences',
        'Word Problems',
        'Mental Math',
        'Basic Algebra',
        'Data & Graphs',
    ];

    /**
     * Available hobbies (max 5 can be selected)
     */
    private const HOBBIES = [
        'Reading Books',
        'Drawing & Art',
        'Playing Sports',
        'Video Games',
        'Music & Singing',
        'Dancing',
        'Cooking & Baking',
        'Science Experiments',
        'Building & Crafts',
        'Outdoor Adventures',
    ];

    /**
     * Available game mode preferences
     */
    private const GAME_MODES = [
        'Timed Challenge',
        'Practice Mode',
        'Story Mode',
        'Multiplayer Race',
        'Daily Quest',
        'Mixed Adventure',
    ];

    /**
     * Show the student profile (read-only view)
     */
    public function show()
    {
        $user = Auth::user();
        return view('student.profile.show', compact('user'));
    }

    /**
     * Show the profile edit form
     */
    public function edit()
    {
        $user = Auth::user();
        
        // Get student's earned badges that actually meet requirements
        $allEarnedBadges = $user->badges()->orderBy('earned_at', 'desc')->get();
        
        // Calculate stats directly to validate badges
        $scoreService = new \App\Services\StudentScoreService();
        $bestScores = $scoreService->getBestScoresPerGame($user->id);
        $stars = $scoreService->getStarsPerGame($user->id);
        
        $totalScore = $bestScores->sum('best_score');
        $totalStars = $stars->sum('stars');
        
        // Get levels completed - count based on level_scores which is a JSON array
        $progressRecords = \App\Models\StudentGameProgress::where('student_id', $user->id)->get();
        $levelsCompleted = $progressRecords->sum(function($progress) {
            return is_array($progress->level_scores) ? count($progress->level_scores) : 0;
        });
        
        // Get games played (count of distinct game_id in progress)
        $gamesPlayed = \App\Models\StudentGameProgress::where('student_id', $user->id)
            ->distinct('game_id')
            ->count('game_id');
        
        // Get current streak - simplified calculation
        $recentActivities = \App\Models\StudentDailyActivity::where('student_id', $user->id)
            ->where('activity_date', '>=', now()->subDays(30))
            ->orderBy('activity_date', 'desc')
            ->pluck('activity_date')
            ->map(fn($date) => Carbon::parse($date))
            ->toArray();
        
        $currentStreak = 0;
        if (!empty($recentActivities)) {
            $currentStreak = 1;
            for ($i = 0; $i < count($recentActivities) - 1; $i++) {
                if ($recentActivities[$i]->diffInDays($recentActivities[$i + 1]) === 1) {
                    $currentStreak++;
                } else {
                    break;
                }
            }
        }
        
        // Filter badges to only include ones that meet current requirements
        $earnedBadges = $allEarnedBadges->filter(function($badge) use ($currentStreak, $totalScore, $levelsCompleted, $gamesPlayed, $totalStars) {
            $name = $badge->badge_name;
            
            // Streak badges
            if (str_contains($name, 'Fire Starter') && $currentStreak >= 3) return true;
            if (str_contains($name, 'Week Warrior') && $currentStreak >= 7) return true;
            if (str_contains($name, 'Fortnight Champion') && $currentStreak >= 14) return true;
            if (str_contains($name, 'Monthly Master') && $currentStreak >= 30) return true;
            
            // Score badges
            if (str_contains($name, 'Century Club') && $totalScore >= 100) return true;
            if (str_contains($name, 'High Scorer') && $totalScore >= 500) return true;
            if (str_contains($name, 'Thousand Master') && $totalScore >= 1000) return true;
            if (str_contains($name, 'Elite Explorer') && $totalScore >= 2500) return true;
            
            // Achievement badges
            if (str_contains($name, 'First Steps') && $levelsCompleted >= 1) return true;
            if (str_contains($name, 'Game Explorer') && $gamesPlayed >= 4) return true;
            if (str_contains($name, 'Star Collector') && $totalStars >= 50) return true;
            if (str_contains($name, 'Level Master') && $levelsCompleted >= 25) return true;
            
            // If none of the above, don't show it
            return false;
        });
        
        return view('student.profile.edit', [
            'user' => $user,
            'mathTopics' => self::MATH_TOPICS,
            'hobbies' => self::HOBBIES,
            'gameModes' => self::GAME_MODES,
            'earnedBadges' => $earnedBadges,
        ]);
    }

    /**
     * Update student profile (general fields except username, password, avatar)
     */
    public function update(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'nickname' => ['nullable', 'string', 'max:20', new ProfanityFilterRule()],
            'birthdate' => ['nullable', 'date', 'after_or_equal:2011-01-01', 'before_or_equal:2019-01-01', 'before_or_equal:today'],
            'favorite_math_topic' => ['nullable', 'string', 'max:50', 'in:' . implode(',', self::MATH_TOPICS)],
            'bio' => ['nullable', 'string', 'max:60', new ProfanityFilterRule()],
            'hobbies' => ['nullable', 'array', 'max:5'],
            'hobbies.*' => ['string', 'in:' . implode(',', self::HOBBIES)],
            'game_mode_preference' => ['nullable', 'string', 'max:50', 'in:' . implode(',', self::GAME_MODES)],
            'sound_effects_volume' => ['nullable', 'integer', 'min:0', 'max:100'],
            'music_volume' => ['nullable', 'integer', 'min:0', 'max:100'],
            'practice_reminders' => ['boolean'],
            'streak_alerts' => ['boolean'],
            'display_badge' => ['nullable', 'array', 'max:3'],
            'display_badge.*' => ['integer', 'exists:student_badges,id'],
        ]);

        // Track changes for audit log
        $changes = [];
        foreach ($validated as $field => $value) {
            if (in_array($field, ['hobbies', 'display_badge'])) {
                $oldValue = $user->$field ?? [];
                $newValue = $value ?? [];
                if (json_encode($oldValue) !== json_encode($newValue)) {
                    $changes[$field] = [
                        'old' => $oldValue,
                        'new' => $newValue,
                    ];
                }
            } else {
                if ($user->$field != $value) {
                    $changes[$field] = [
                        'old' => $user->$field,
                        'new' => $value,
                    ];
                }
            }
        }

        // Update user profile
        $user->update($validated);
        $user->profile_updated_at = \Illuminate\Support\Carbon::now();
        $user->save();

        // Log changes
        foreach ($changes as $field => $change) {
            ProfileChangeLog::create([
                'user_id' => $user->id,
                'field_name' => $field,
                'old_value' => is_array($change['old']) ? json_encode($change['old']) : $change['old'],
                'new_value' => is_array($change['new']) ? json_encode($change['new']) : $change['new'],
                'changed_by_role' => 'student',
                'changed_by_user_id' => $user->id,
            ]);
        }

        return redirect()->route('student.profile.edit')
            ->with('success', '✨ Profile updated successfully!');
    }

    /**
     * Update display name (unrestricted, no rate limit)
     */
    public function updateDisplayName(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'display_name' => [
                'required',
                'string',
                'max:100',
                new ProfanityFilterRule(),
            ],
        ]);

        $oldDisplayName = $user->display_name ?? ($user->first_name . ' ' . $user->last_name);
        $newDisplayName = $validated['display_name'];

        // Update display name
        $user->display_name = $newDisplayName;
        $user->save();

        // Log the change
        ProfileChangeLog::create([
            'user_id' => $user->id,
            'field_name' => 'display_name',
            'old_value' => $oldDisplayName,
            'new_value' => $newDisplayName,
            'changed_by_role' => 'student',
            'changed_by_user_id' => $user->id,
        ]);

        return redirect()->route('student.profile.edit')
            ->with('success', '✨ Display name updated successfully!');
    }

    /**
     * Update username (rate-limited to 3 times per day) - DEPRECATED
     * Keeping for backwards compatibility but username changes are now disabled
     */
    public function updateUsername(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:255',
                'unique:users,username,' . $user->id,
                new ProfanityFilterRule(),
                new UsernameRateLimitRule(),
            ],
        ]);

        $oldUsername = $user->username;
        $newUsername = $validated['username'];

        // Store original username if this is the first change
        if (!$user->original_username) {
            $user->original_username = $oldUsername;
        }

        // Update username and counter
        $today = Carbon::today();
        if ($user->last_username_change && Carbon::parse($user->last_username_change)->isBefore($today)) {
            // Reset counter for new day
            $user->username_changes_count = 1;
        } else {
            // Increment counter
            $user->username_changes_count = ($user->username_changes_count ?? 0) + 1;
        }

        $user->username = $newUsername;
        $user->last_username_change = \Illuminate\Support\Carbon::now();
        $user->save();

        // Log the change
        ProfileChangeLog::create([
            'user_id' => $user->id,
            'field_name' => 'username',
            'old_value' => $oldUsername,
            'new_value' => $newUsername,
            'changed_by_role' => 'student',
            'changed_by_user_id' => $user->id,
        ]);

        // Notify teacher
        if ($user->classrooms()->exists()) {
            foreach ($user->classrooms as $classroom) {
                TeacherNotification::create([
                    'teacher_id' => $classroom->teacher_id,
                    'student_id' => $user->id,
                    'notification_type' => 'username_change',
                    'message' => "{$user->first_name} {$user->last_name} changed username from '{$oldUsername}' to '{$newUsername}'",
                ]);
            }
        }

        $remainingChanges = 3 - $user->username_changes_count;
        return redirect()->route('student.profile.edit')
            ->with('success', "🎮 Username updated! You have {$remainingChanges} change(s) remaining today.");
    }

    /**
     * Update password/PIN
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $user->password = Hash::make($validated['password']);
        $user->save();

        // Log the change (without storing actual passwords)
        ProfileChangeLog::create([
            'user_id' => $user->id,
            'field_name' => 'password',
            'old_value' => '********',
            'new_value' => '********',
            'changed_by_role' => 'student',
            'changed_by_user_id' => $user->id,
        ]);

        return redirect()->route('student.profile.edit')
            ->with('success', '🔒 Password updated successfully!');
    }

    /**
     * Update avatar (upload custom or select preset)
     */
    public function updateAvatar(Request $request, SupabaseStorageService $supabaseStorage)
    {
        $user = Auth::user();
        
        try {
            $validated = $request->validate([
                'avatar_type' => ['required', 'in:preset,upload'],
                'avatar_preset' => ['required_if:avatar_type,preset', 'nullable', 'string', 'max:100'],
                'avatar_upload' => ['required_if:avatar_type,upload', 'nullable', 'image', 'mimes:jpeg,jpg,png,gif', 'max:2048'], // 2MB max
            ]);

            $oldAvatar = $user->avatar_character;
            $oldAvatarUpload = $user->avatar_upload_path;

            if ($validated['avatar_type'] === 'preset') {
                // Using preset avatar
                $user->avatar_character = $validated['avatar_preset'];
                
                // Delete old uploaded avatar if exists
                if ($oldAvatarUpload) {
                    // Delete from Supabase if configured, otherwise local storage
                    if ($supabaseStorage->isConfigured() && str_starts_with($oldAvatarUpload, 'http')) {
                        $path = basename(parse_url($oldAvatarUpload, PHP_URL_PATH));
                        $supabaseStorage->delete($path);
                    } else if (!str_starts_with($oldAvatarUpload, 'http')) {
                        Storage::disk('public')->delete($oldAvatarUpload);
                    }
                    $user->avatar_upload_path = null;
                }
            } else {
                // Upload custom avatar
                if ($request->hasFile('avatar_upload')) {
                    $file = $request->file('avatar_upload');
                    
                    // Verify file is valid
                    if (!$file->isValid()) {
                        return redirect()->route('student.profile.edit')
                            ->with('error', '❌ File upload failed. Please try again.');
                    }
                    
                    $filename = 'avatar_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                    
                    // Try Supabase Storage first, fallback to local storage
                    if ($supabaseStorage->isConfigured()) {
                        // Delete old uploaded avatar from Supabase if exists
                        if ($oldAvatarUpload && str_starts_with($oldAvatarUpload, 'http')) {
                            $oldPath = basename(parse_url($oldAvatarUpload, PHP_URL_PATH));
                            $supabaseStorage->delete($oldPath);
                        }
                        
                        // Upload to Supabase
                        $result = $supabaseStorage->upload($file, $filename);
                        
                        if ($result['success']) {
                            $user->avatar_upload_path = $result['url'];
                        } else {
                            return redirect()->route('student.profile.edit')
                                ->with('error', '❌ Failed to upload avatar: ' . $result['error']);
                        }
                    } else {
                        // Fallback to local storage
                        // Delete old uploaded avatar if exists
                        if ($oldAvatarUpload && !str_starts_with($oldAvatarUpload, 'http')) {
                            Storage::disk('public')->delete($oldAvatarUpload);
                        }
                        
                        // Ensure avatars directory exists
                        Storage::disk('public')->makeDirectory('avatars');
                        
                        // Store the file
                        $path = $file->storeAs('avatars', $filename, 'public');
                        
                        if (!$path) {
                            \Log::error('Failed to store avatar file', [
                                'user_id' => $user->id,
                                'filename' => $filename,
                            ]);
                            return redirect()->route('student.profile.edit')
                                ->with('error', '❌ Failed to save avatar file. Please check server permissions.');
                        }
                        
                        $user->avatar_upload_path = $path;
                        
                        \Log::info('Avatar uploaded successfully', [
                            'user_id' => $user->id,
                            'path' => $path,
                        ]);
                    }
                    
                    $user->avatar_character = null; // Clear preset when uploading
                }
            }

            $user->save();

            // Log the change
            ProfileChangeLog::create([
                'user_id' => $user->id,
                'field_name' => 'avatar',
                'old_value' => $oldAvatar ?? $oldAvatarUpload ?? 'none',
                'new_value' => $user->avatar_character ?? $user->avatar_upload_path ?? 'none',
                'changed_by_role' => 'student',
                'changed_by_user_id' => $user->id,
            ]);

            return redirect()->route('student.profile.edit')
                ->with('success', '🎨 Avatar updated successfully!');
                
        } catch (\Exception $e) {
            \Log::error('Avatar update failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return redirect()->route('student.profile.edit')
                ->with('error', '❌ Avatar update failed: ' . $e->getMessage());
        }
    }

    /**
     * View change history for student's own profile
     */
    public function history()
    {
        $user = Auth::user();
        
        $logs = ProfileChangeLog::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(20);
        
        return view('student.profile.history', compact('logs', 'user'));
    }
}
