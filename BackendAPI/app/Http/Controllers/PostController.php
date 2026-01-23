<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\Request;
use App\Events\PostReposted;
use Illuminate\Support\Facades\Auth;

class PostController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        if (!$user) {
            // Public feed for unauthenticated users (if allowed)
            $posts = Post::where('privacy', 'public')
                ->with(['user', 'likes', 'comments' => function ($q) {
                    $q->with('user')->withReplies();
                }, 'originalPost.user'])
                ->latest()
                ->paginate(10);
            return response()->json($posts);
        }

        $friendIds = $user->getFriendIds()->toArray();

        $posts = Post::where(function ($query) use ($user, $friendIds) {
            // 1. Own posts (all)
            $query->where('user_id', $user->id)
                // 2. Friends' posts (public or friends)
                ->orWhere(function ($q) use ($friendIds) {
                    $q->whereIn('user_id', $friendIds)
                        ->whereIn('privacy', ['public', 'friends']);
                })
                // 3. Strangers' posts (public only)
                ->orWhere('privacy', 'public');
        })
            ->with(['user', 'likes', 'comments' => function ($q) {
                $q->with('user')->withReplies();
            }, 'originalPost.user'])
            ->latest()
            ->paginate(10);

        return response()->json($posts);
    }

    // Get posts for a specific user
    public function userPosts(User $user)
    {
        try {
            $currentUser = Auth::user();

            if (!$currentUser) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }

            // Privacy Check
            if ($user->id !== $currentUser->id && $user->is_private) {
                if (!$user->isFriendWith($currentUser->id)) {
                    // Debug logging (optional, can remove later)
                    // \Log::info("Access denied for user {$currentUser->id} to private profile {$user->id}");
                    return response()->json([], 200);
                }
            }

            // Base query for user's posts
            $query = $user->posts()
                ->with(['user', 'likes', 'comments' => function ($q) {
                    $q->with('user')->withReplies();
                }, 'originalPost.user'])
                ->latest();

            // Filter based on relationship
            if ($user->id === $currentUser->id) {
                // Owner sees all
            } elseif ($user->isFriendWith($currentUser->id)) {
                // Friend sees public and friends
                $query->whereIn('privacy', ['public', 'friends']);
            } else {
                // Stranger sees only public
                $query->where('privacy', 'public');
            }

            $posts = $query->paginate(10);

            return response()->json($posts);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Server Error in userPosts',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'content' => 'required_without:images',
            'images' => 'nullable|array',
            'privacy' => 'in:public,friends,only_me',
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Sync visibility with privacy
        $visibility = 'public';
        if ($validated['privacy'] === 'only_me') {
            $visibility = 'private';
        } elseif ($validated['privacy'] === 'friends') {
            $visibility = 'friends';
        }

        $post = $user->posts()->create(array_merge($validated, ['visibility' => $visibility]));

        // Broadcast new post to profile channel (publicly)
        broadcast(new \App\Events\PostCreated($post->load('user')))->toOthers();

        return response()->json([
            'message' => 'Post created',
            'new_post' => $post->load(['user', 'originalPost.user', 'likes', 'comments' => function ($q) {
                $q->with('user')->withReplies();
            }])
        ], 201);
    }

    public function like(Post $post)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $like = $post->likes()->where('user_id', $user->id)->first();

        if ($like) {
            $like->delete();
            // Should verify if we want to broadcast unlikes too.
            // For now only likes.
            broadcast(new \App\Events\PostLiked($post->id, $post->likes()->count(), $user->id))->toOthers();
            return response()->json(['message' => 'Unliked']);
        } else {
            $post->likes()->create(['user_id' => $user->id]);

            // Dispatch PostLiked event (for feed counters)
            broadcast(new \App\Events\PostLiked($post->id, $post->likes()->count(), $user->id))->toOthers();

            // Dispatch Notification (for bell icon)
            if ($post->user_id !== $user->id) {
                $notification = \App\Models\Notification::where('post_id', $post->id)
                    ->where('type', 'like')
                    ->first();

                if ($notification) {
                    $actorIds = $notification->actor_ids ?? [];
                    if (!in_array($user->id, $actorIds)) {
                        array_unshift($actorIds, $user->id); // Add to front
                        $notification->actor_ids = $actorIds;
                        $notification->read_status = false;
                        $count = count($actorIds);
                        $notification->content = "<strong>{$user->name}</strong> and " . ($count - 1) . " others liked your post.";
                        if ($count === 1) {
                            $notification->content = "<strong>{$user->name}</strong> liked your post.";
                        }
                        $notification->save();
                    }
                } else {
                    $notification = \App\Models\Notification::create([
                        'user_id' => $post->user_id,
                        'post_id' => $post->id,
                        'type' => 'like',
                        'actor_ids' => [$user->id],
                        'content' => "<strong>{$user->name}</strong> liked your post.",
                        'read_status' => false
                    ]);
                }

                // Broadcast the notification to the post owner
                broadcast(new \App\Events\NotificationEvent($notification));
            }

            return response()->json(['message' => 'Liked']);
        }
    }

    public function destroy(Post $post)
    {
        \Illuminate\Support\Facades\Log::info("Attempting to delete post: {$post->id} by user: " . Auth::id());

        if ($post->user_id !== Auth::id()) {
            \Illuminate\Support\Facades\Log::warning("Unauthorized delete attempt for post: {$post->id}");
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $postId = $post->id;
        $userId = $post->user_id;

        $post->delete();

        \Illuminate\Support\Facades\Log::info("Post soft deleted: {$post->id}");

        broadcast(new \App\Events\PostDeleted($postId, $userId))->toOthers();

        return response()->json(['message' => 'Post deleted']);
    }

    public function comment(Request $request, Post $post)
    {
        $request->validate([
            'content' => 'required|string|max:1000',
            'parent_id' => 'nullable|exists:comments,id'
        ]);

        $comment = $post->comments()->create([
            'user_id' => Auth::id(),
            'content' => $request->input('content'),
            'parent_id' => $request->input('parent_id')
        ]);

        return response()->json($comment->load('user'), 201);
    }

    public function toggleCommentLike($commentId)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $comment = \App\Models\Comment::findOrFail($commentId);

        $like = $comment->likes()->where('user_id', $user->id)->first();

        if ($like) {
            $like->delete();
            return response()->json(['message' => 'Unliked']);
        } else {
            $comment->likes()->create(['user_id' => $user->id]);
            return response()->json(['message' => 'Liked']);
        }
    }

    public function repost(Post $post)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Check if already reposted
        $existingRepost = $post->repostedBy()->where('user_id', $user->id)->first();

        if ($existingRepost) {
            return response()->json(['message' => 'Already reposted'], 400);
        }

        // Add to reposts table (pivot) to track who reposted what
        $post->repostedBy()->attach($user->id);
        $post->increment('repost_count');

        // Create a new Post record for the feed
        $newPost = Post::create([
            'user_id' => $user->id,
            'original_post_id' => $post->id,
            'content' => $post->content,
            'images' => $post->images,
            'video' => $post->video,
            'privacy' => 'public',
            'visibility' => 'public',
        ]);

        // Broadcast the new post creation (so it appears in feeds in real-time)
        broadcast(new \App\Events\PostCreated($newPost->load(['user', 'originalPost.user'])))->toOthers();

        return response()->json([
            'message' => 'Reposted',
            'is_reposted' => true,
            'repost_count' => $post->repost_count,
            'new_post' => $newPost->load(['user', 'originalPost.user', 'likes', 'comments'])
        ], 200);
    }

    public function toggleSave(Post $post)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $toggled = $post->savedBy()->toggle($user->id);
        $isSaved = count($toggled['attached']) > 0;

        return response()->json([
            'is_saved' => $isSaved,
            'message' => $isSaved ? 'Post saved' : 'Post unsaved'
        ]);
    }

    public function userReposts(User $user)
    {
        // Fetch posts created by this user that are reposts (have original_post_id)
        $posts = $user->reposts()
            ->with(['user', 'likes', 'comments' => function ($q) {
                $q->with('user')->withReplies();
            }, 'originalPost.user'])
            ->latest()
            ->paginate(10);

        return response()->json($posts);
    }

    public function userSavedPosts(User $user)
    {
        // Helper to check if viewing self
        if (Auth::id() !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Fetch posts saved by this user
        $posts = $user->savedPosts()
            ->with(['user', 'likes', 'comments' => function ($q) {
                $q->with('user')->withReplies();
            }, 'originalPost.user'])
            ->latest('saved_posts.created_at') // Access pivot timestamp
            ->paginate(10);

        return response()->json($posts);
    }

    public function userPrivatePosts(User $user)
    {
        // Helper to check if viewing self
        if (Auth::id() !== $user->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $posts = $user->privatePosts()
            ->with(['user', 'likes', 'comments' => function ($q) {
                $q->with('user')->withReplies();
            }, 'originalPost.user'])
            ->latest()
            ->paginate(10);

        return response()->json($posts);
    }

    public function toggleHide(Post $post)
    {
        if ($post->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $post->is_hidden = !$post->is_hidden;
        $post->save();

        return response()->json([
            'message' => $post->is_hidden ? 'Post hidden' : 'Post visible',
            'is_hidden' => $post->is_hidden
        ]);
    }

    public function report(Post $post, Request $request)
    {
        $request->validate(['reason' => 'required|string']);

        \App\Models\Report::create([
            'user_id' => Auth::id(),
            'post_id' => $post->id,
            'reason' => $request->reason,
        ]);

        return response()->json(['message' => 'Post reported']);
    }

    public function updateComment(Request $request, $commentId)
    {
        $request->validate([
            'content' => 'required|string|max:1000'
        ]);

        $comment = \App\Models\Comment::findOrFail($commentId);

        // Authorization: Only comment owner can edit
        if ($comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $comment->update([
            'content' => $request->input('content')
        ]);

        return response()->json($comment->load('user'), 200);
    }

    public function deleteComment($commentId)
    {
        $comment = \App\Models\Comment::findOrFail($commentId);

        // Authorization: Only comment owner can delete
        if ($comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $comment->delete();

        return response()->json(['message' => 'Comment deleted'], 200);
    }

    public function hideComment($commentId)
    {
        $comment = \App\Models\Comment::findOrFail($commentId);

        // Toggle hidden status
        $comment->update([
            'is_hidden' => !$comment->is_hidden
        ]);

        $status = $comment->is_hidden ? 'hidden' : 'visible';
        return response()->json(['message' => "Comment {$status}", 'is_hidden' => $comment->is_hidden], 200);
    }

    public function fetchLatest(Request $request)
    {
        $request->validate([
            'after_id' => 'required|integer',
        ]);

        $afterId = $request->input('after_id');

        /** @var \App\Models\User $user */
        $user = Auth::user();

        if (!$user) {
            $posts = Post::where('id', '>', $afterId)
                ->where('privacy', 'public')
                ->with(['user', 'likes', 'comments' => function ($q) {
                    $q->with('user')->withReplies();
                }, 'originalPost.user'])
                ->latest()
                ->take(10)
                ->get();
            return response()->json($posts);
        }

        $friendIds = $user->getFriendIds()->toArray();

        // Same logic as index but filtered by ID
        $posts = Post::where('id', '>', $afterId)
            ->where(function ($query) use ($user, $friendIds) {
                // 1. Own posts (all)
                $query->where('user_id', $user->id)
                    // 2. Friends' posts (public or friends)
                    ->orWhere(function ($q) use ($friendIds) {
                        $q->whereIn('user_id', $friendIds)
                            ->whereIn('privacy', ['public', 'friends']);
                    })
                    // 3. Strangers' posts (public only)
                    ->orWhere('privacy', 'public');
            })
            ->with(['user', 'likes', 'comments' => function ($q) {
                $q->with('user')->withReplies();
            }, 'originalPost.user'])
            ->latest()
            ->take(10) // Limit to avoid massive payloads
            ->get();

        return response()->json($posts);
    }

    public function fetchLatestComments(Request $request, Post $post)
    {
        $afterId = $request->query('after_id', 0);

        $comments = $post->comments()
            ->where('id', '>', $afterId)
            ->with(['user', 'replies' => function ($q) {
                $q->with('user');
            }])
            ->orderBy('id', 'asc')
            ->limit(30)
            ->get();

        return response()->json($comments);
    }

    public function fetchStats(Request $request)
    {
        $request->validate([
            'post_ids' => 'required|array',
            'post_ids.*' => 'integer'
        ]);

        $postIds = $request->input('post_ids');

        $posts = Post::whereIn('id', $postIds)
            ->withCount(['likes', 'comments'])
            ->get(['id']);

        $stats = $posts->mapWithKeys(function ($post) {
            return [$post->id => [
                'likes_count' => $post->likes_count,
                'comments_count' => $post->comments_count
            ]];
        });

        return response()->json($stats);
    }
}
