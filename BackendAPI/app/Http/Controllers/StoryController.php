<?php

namespace App\Http\Controllers;

use App\Models\Story;
use App\Models\StoryView;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class StoryController extends Controller
{
    /**
     * Get all active stories (grouped by user)
     */
    public function index()
    {
        /** @var User $user */
        $user = Auth::user();

        // Get friend IDs and convert to array safely
        $friendIds = $user ? $user->getFriendIds()->toArray() : [];
        $allowedUserIds = array_merge($friendIds, [$user->id]);

        // Fetch active stories from friends + self
        $stories = Story::active()
            ->whereIn('user_id', $allowedUserIds)
            ->with(['user', 'views.viewer'])
            ->orderBy('created_at', 'asc') // Instagram shows oldest first within a user's group
            ->get()
            ->map(function ($story) use ($user) {
                // Add a simple flag for the frontend
                $story->is_viewed = $story->views->contains('viewer_id', $user->id);
                return $story;
            })
            ->groupBy('user_id');

        return response()->json($stories);
    }

    /**
     * Create a new story
     */
    public function store(Request $request)
    {
        $request->validate([
            'media_type' => 'required|in:image,video,text',
            'media' => 'required_unless:media_type,text|file|mimes:jpeg,png,jpg,gif,mp4,mov,avi|max:51200', // 50MB max
            'caption' => 'nullable|string|max:500',
        ]);

        $mediaUrl = null;

        // Handle file upload for image/video
        if ($request->hasFile('media') && $request->media_type !== 'text') {
            $file = $request->file('media');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('stories', $filename, 'public');
            $mediaUrl = $path;
        }

        $story = Story::create([
            'user_id' => Auth::id(),
            'media_type' => $request->media_type,
            'media_url' => $mediaUrl,
            'caption' => $request->caption,
            'expires_at' => now()->addHours(24), // 24-hour expiry
        ]);

        // Broadcast new story event (real-time)
        broadcast(new \App\Events\StoryCreated($story->load('user')))->toOthers();

        return response()->json([
            'message' => 'Story created successfully',
            'story' => $story->load('user')
        ], 201);
    }

    /**
     * Get a single story
     */
    public function show(Story $story)
    {
        // Check if user is authorized (owner or friend)
        $user = Auth::user();
        if ($story->user_id !== $user->id) {
            $friendIds = $user->getFriendIds()->toArray();
            if (!in_array($story->user_id, $friendIds)) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
        }

        return response()->json($story->load(['user', 'views.viewer']));
    }

    /**
     * Record a view on a story
     */
    public function recordView(Story $story)
    {
        try {
            // Create view record (unique constraint prevents duplicates)
            StoryView::create([
                'story_id' => $story->id,
                'viewer_id' => Auth::id(),
                'viewed_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Duplicate view - silently ignore
        }

        // Return updated viewer list
        return response()->json([
            'message' => 'View recorded',
            'viewers' => $story->fresh()->load('views.viewer')->views
        ]);
    }

    /**
     * Delete a story (owner only)
     */
    public function destroy(Story $story)
    {
        if ($story->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $story->delete();

        return response()->json(['message' => 'Story deleted']);
    }
}
