<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'bio' => 'nullable|string|max:500',
            'job_title' => 'nullable|string|max:255',
            'is_private' => 'sometimes|boolean',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // 2MB max
            'cover_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120', // 5MB max
        ]);

        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        // Handle cover photo upload
        if ($request->hasFile('cover_photo')) {
            // Delete old cover photo if exists
            if ($user->cover && Storage::disk('public')->exists($user->cover)) {
                Storage::disk('public')->delete($user->cover);
            }
            $validated['cover'] = $request->file('cover_photo')->store('covers', 'public');
            unset($validated['cover_photo']); // Remove the input name so it doesn't try to update a non-existent column
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->get('q');

        $users = User::where('name', 'like', "%{$query}%")
            ->orWhere('username', 'like', "%{$query}%")
            ->limit(10)
            ->get();

        return response()->json($users);
    }

    public function recommendations()
    {
        try {
            $currentUser = Auth::user();

            // Exclude current user, existing friends, AND sent requests
            $friendIds = $currentUser->getFriendIds();
            $sentRequestIds = $currentUser->sentFriendRequests()->pluck('receiver_id');

            $excludeIds = $friendIds->merge($sentRequestIds)->push($currentUser->id);

            $users = User::whereNotIn('id', $excludeIds)
                ->latest()
                ->limit(100)
                ->get()
                ->map(function ($user) use ($currentUser, $friendIds) {
                    // Calculate mutual friends
                    $userFriendIds = $user->getFriendIds();
                    $mutualIds = $userFriendIds->intersect($friendIds);

                    $user->mutual_friends_count = $mutualIds->count();

                    // Get preview of mutual friends (limit 5)
                    if ($user->mutual_friends_count > 0) {
                        $user->mutual_friends = User::whereIn('id', $mutualIds->take(5))
                            ->get(['id', 'name', 'avatar']);
                    } else {
                        $user->mutual_friends = [];
                    }

                    return $user;
                });

            return response()->json($users);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Server Error in recommendations',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    public function show($idOrUsername)
    {
        $user = User::where('id', $idOrUsername)
            ->orWhere('username', $idOrUsername)
            ->firstOrFail();

        // Track profile view
        if (Auth::check() && Auth::id() !== $user->id) {
            $view = \App\Models\ProfileView::where('user_id', $user->id)
                ->where('viewer_id', Auth::id())
                ->first();

            if ($view) {
                $view->increment('interaction_count');
                $view->update(['last_viewed_at' => now()]);
            } else {
                \App\Models\ProfileView::create([
                    'user_id' => $user->id,
                    'viewer_id' => Auth::id(),
                    'interaction_count' => 1,
                    'last_viewed_at' => now(),
                ]);
            }
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'avatar' => $user->avatar,
            'cover' => $user->cover,
            'bio' => $user->bio,
            'job_title' => $user->job_title,
            'website' => $user->website,
            'is_verified' => $user->is_verified,
            'is_private' => $user->is_private,
            'created_at' => $user->created_at,
            'friendsCount' => $user->sentFriendRequests()->where('status', 'accepted')->count() +
                $user->receivedFriendRequests()->where('status', 'accepted')->count(),
            'profile_views' => $user->profileViews()->count(), // Return unique count
            'followers_sample' => User::whereIn('id', $user->getFriendIds())
                ->inRandomOrder()
                ->limit(3)
                ->get(['avatar'])
                ->map(fn($u) => $u->avatar),
        ]);
    }

    public function viewers(Request $request)
    {
        $user = $request->user();

        // Auto-cleanup: Remove views older than 7 days
        // This ensures the list is always fresh even without a cron job
        \App\Models\ProfileView::where('last_viewed_at', '<=', now()->subDays(7))->delete();

        $viewers = $user->profileViews()
            ->with(['viewer:id,name,username,avatar,job_title'])
            ->orderByDesc('last_viewed_at')
            ->paginate(20);

        return response()->json($viewers);
    }

    public function blockUser(Request $request, User $user)
    {
        $currentUser = Auth::user();
        if ($currentUser->id === $user->id) {
            return response()->json(['message' => 'You cannot block yourself'], 400);
        }

        \App\Models\Block::firstOrCreate([
            'user_id' => $currentUser->id,
            'blocked_id' => $user->id
        ]);

        return response()->json(['success' => true]);
    }

    public function reportUser(Request $request, User $user)
    {
        $request->validate(['reason' => 'required|string']);

        \App\Models\Report::create([
            'user_id' => Auth::id(),
            'reported_user_id' => $user->id,
            'reason' => $request->reason
        ]);

        return response()->json(['success' => true]);
    }
}
