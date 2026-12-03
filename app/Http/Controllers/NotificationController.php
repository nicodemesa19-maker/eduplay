<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Display all notifications
     */
    public function index()
    {
        $user = Auth::user();
        $notifications = $user->notifications()
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        // Use different views based on user role
        if ($user->role === 'student') {
            return view('notifications.student', compact('notifications'));
        }
        
        // Admin and teachers get the professional view
        return view('notifications.professional', compact('notifications'));
    }

    /**
     * Get unread notifications (AJAX)
     */
    public function getUnread()
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated',
                    'notifications' => [],
                    'count' => 0
                ], 401);
            }

            $notifications = $user->notifications()
                ->unread()
                ->orderBy('created_at', 'desc')
                ->limit(3)
                ->get();

            return response()->json([
                'success' => true,
                'notifications' => $notifications,
                'count' => $user->unreadNotificationsCount(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error getting unread notifications: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error loading notifications',
                'error' => config('app.debug') ? $e->getMessage() : 'Server error',
                'notifications' => [],
                'count' => 0
            ], 500);
        }
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($id)
    {
        try {
            $notification = Notification::where('id', $id)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            $notification->markAsRead();

            if (request()->expectsJson() || request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Notification marked as read'
                ]);
            }

            return redirect()->back();
        } catch (\Exception $e) {
            \Log::error('Error marking notification as read: ' . $e->getMessage());
            
            if (request()->expectsJson() || request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 404);
            }
            
            return redirect()->back()->with('error', 'Notification not found');
        }
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        try {
            $user = Auth::user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $updated = $user->notifications()->unread()->update(['read_at' => now()]);

            // Always return JSON for AJAX requests
            if (request()->expectsJson() || request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'All notifications marked as read',
                    'updated' => $updated
                ]);
            }

            return redirect()->back()->with('success', 'All notifications marked as read');
        } catch (\Exception $e) {
            \Log::error('Error marking all notifications as read: ' . $e->getMessage());
            
            if (request()->expectsJson() || request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }
            
            return redirect()->back()->with('error', 'Failed to mark notifications as read');
        }
    }

    /**
     * Delete notification
     */
    public function delete($id)
    {
        $notification = Notification::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $notification->delete();

        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Notification deleted');
    }

    /**
     * Delete all read notifications
     */
    public function deleteAllRead()
    {
        Auth::user()->notifications()->read()->delete();

        if (request()->ajax()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'All read notifications deleted');
    }
}
