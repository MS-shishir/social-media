<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Get ranked notifications for the authenticated user
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $limit = $request->input('limit', 20);
        $unreadOnly = $request->boolean('unread_only', false);

        $query = Notification::where('user_id', $user->id)
            ->with(['post']);

        if ($unreadOnly) {
            $query->where('read_status', false);
        }

        $notifications = $query->orderBy('read_status', 'asc') // Unread first
            ->orderBy('score', 'desc')      // High score first
            ->orderBy('created_at', 'desc') // Recency
            ->paginate($limit);

        // Transformation to include actor details
        $notifications->getCollection()->transform(function ($notification) {
            // Only fetch the last 3 actors to save memory/performance
            $recentActorIds = array_slice($notification->actor_ids ?? [], -3);

            $notification->makeHidden('actor_ids');

            $notification->actors_data = \App\Models\User::whereIn('id', $recentActorIds)
                ->select('id', 'name', 'avatar', 'username')
                ->get();
            return $notification;
        });

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => Notification::where('user_id', $user->id)->where('read_status', false)->count()
        ]);
    }

    /**
     * Mark all or specific notifications as read
     */
    public function markAsRead(Request $request)
    {
        $user = Auth::user();
        $notificationId = $request->input('id');

        if ($notificationId) {
            Notification::where('user_id', $user->id)
                ->where('id', $notificationId)
                ->update(['read_status' => true]);
        } else {
            Notification::where('user_id', $user->id)
                ->update(['read_status' => true]);
        }

        return response()->json([
            'message' => 'Marked as read',
            'unread_count' => Notification::where('user_id', $user->id)->where('read_status', false)->count()
        ]);
    }

    /**
     * Delete a notification
     */
    public function destroy($id)
    {
        Notification::where('user_id', Auth::id())
            ->where('id', $id)
            ->delete();

        return response()->json(['message' => 'Notification deleted']);
    }
}
