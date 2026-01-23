<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Events\CommentPosted;
use App\Events\CommentUpdated;
use App\Events\CommentDeleted;
use App\Events\CommentHidden;
use App\Events\CommentLiked;

class CommentController extends Controller
{
    /**
     * Store a newly created comment in storage.
     */
    public function store(Request $request, Post $post)
    {
        $request->validate([
            'content' => 'required|string|max:1000',
            'parent_id' => 'nullable|integer'
        ]);

        $comment = $post->comments()->create([
            'user_id' => Auth::id(),
            'content' => $request->input('content'),
            'parent_id' => $request->input('parent_id')
        ]);

        // Load user relationship and make sure all appended attributes are included
        $comment->load('user');

        // Broadcast event - include parent_id in the serialization
        broadcast(new CommentPosted($comment))->toOthers();

        // Create notification for post owner
        if ($post->user_id !== Auth::id()) {
            $notification = \App\Models\Notification::create([
                'user_id' => $post->user_id,
                'post_id' => $post->id,
                'type' => 'comment',
                'actor_ids' => [Auth::id()],
                'content' => "<strong>" . Auth::user()->name . "</strong> commented on your post.",
                'read_status' => false
            ]);

            broadcast(new \App\Events\NotificationEvent($notification));
        }

        return response()->json($comment, 201);
    }

    /**
     * Update the specified comment in storage.
     */
    public function update(Request $request, Comment $comment)
    {
        $request->validate([
            'content' => 'required|string|max:1000'
        ]);

        if ($comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $comment->update([
            'content' => $request->input('content')
        ]);

        $comment->load('user');

        broadcast(new CommentUpdated($comment))->toOthers();

        return response()->json($comment);
    }

    /**
     * Remove the specified comment from storage.
     */
    public function destroy(Comment $comment)
    {
        if ($comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $postId = $comment->post_id; // Capture before delete
        $commentId = $comment->id;

        $comment->delete();

        broadcast(new CommentDeleted($commentId, $postId))->toOthers();

        return response()->json(['message' => 'Comment deleted']);
    }

    /**
     * Toggle visibility of the comment (Hide/Unhide).
     */
    public function toggleHide(Comment $comment)
    {
        // Allow Post Owner OR Comment Owner to hide/unhide
        if ($comment->post->user_id !== Auth::id() && $comment->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        // Ensure we have the latest state from DB
        $comment->refresh();

        $comment->is_hidden = !$comment->is_hidden;
        $comment->save();

        $comment->load('user');

        broadcast(new CommentHidden($comment))->toOthers();

        $status = $comment->is_hidden ? 'hidden' : 'visible';
        return response()->json(['message' => "Comment {$status}", 'is_hidden' => $comment->is_hidden]);
    }

    /**
     * Toggle like on a comment.
     */
    public function toggleLike(Comment $comment)
    {
        $user = Auth::user();
        $like = $comment->likes()->where('user_id', $user->id)->first();

        if ($like) {
            $like->delete();
            broadcast(new CommentLiked($comment->id, $comment->post_id, $comment->likes()->count(), $user->id))->toOthers();
            return response()->json(['message' => 'Unliked']);
        } else {
            $comment->likes()->create(['user_id' => $user->id]);
            broadcast(new CommentLiked($comment->id, $comment->post_id, $comment->likes()->count(), $user->id))->toOthers();
            return response()->json(['message' => 'Liked']);
        }
    }
}
