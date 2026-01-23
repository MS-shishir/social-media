<?php

namespace App\Listeners;

use App\Events\PostLiked;
use App\Events\CommentPosted;
use App\Events\CommentLiked;
use App\Events\PostReposted;
use App\Events\FriendRequestSent;
use App\Events\FriendRequestAccepted;
use App\Models\Post;
use App\Models\User;
use App\Models\Comment;
use App\Services\NotificationService;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Auth;

class NotificationSubscriber
{
    protected $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    /**
     * Handle Post Liked
     */
    public function handlePostLiked(PostLiked $event)
    {
        $post = Post::find($event->postId);
        $user = User::find($event->userId);

        if ($post && $user) {
            $this->notificationService->send($user, $post->user_id, 'like', $post->id);
        }
    }

    /**
     * Handle Comment Posted
     */
    public function handleCommentPosted(CommentPosted $event)
    {
        $comment = $event->comment;
        $post = $comment->post;
        $user = $comment->user;

        $notifiedUsers = [];

        // 1. If it's a reply, notify original comment owner (More specific)
        if ($comment->parent_id) {
            $parentComment = Comment::find($comment->parent_id);
            if ($parentComment && $parentComment->user_id !== $user->id) {
                $this->notificationService->send($user, $parentComment->user_id, 'comment', $post->id, "$user->name replied to your comment");
                $notifiedUsers[] = $parentComment->user_id;
            }
        }

        // 2. Notify post owner (General) - Only if not already notified as parent comment owner
        if ($post && !in_array($post->user_id, $notifiedUsers)) {
            $this->notificationService->send($user, $post->user_id, 'comment', $post->id);
        }
    }

    /**
     * Handle Comment Liked
     */
    public function handleCommentLiked(CommentLiked $event)
    {
        $comment = Comment::find($event->commentId);
        $user = User::find($event->userId);

        if ($comment && $user) {
            $this->notificationService->send($user, $comment->user_id, 'like', $comment->post_id, "$user->name liked your comment");
        }
    }

    /**
     * Handle Post Reposted
     */
    public function handlePostReposted(PostReposted $event)
    {
        $originalPost = Post::find($event->postId);
        $user = Auth::user();

        if ($originalPost && $user) {
            $this->notificationService->send($user, $originalPost->user_id, 'repost', $originalPost->id);
        }
    }

    /**
     * Handle Friend Request Sent
     */
    public function handleFriendRequestSent(FriendRequestSent $event)
    {
        $friendship = $event->friendship;
        $sender = $friendship->sender;

        $this->notificationService->send($sender, $friendship->receiver_id, 'follow', null, "$sender->name sent you a friend request");
    }

    /**
     * Handle Friend Request Accepted
     */
    public function handleFriendRequestAccepted(FriendRequestAccepted $event)
    {
        $friendship = $event->friendship;
        $receiver = $friendship->receiver;

        $this->notificationService->send($receiver, $friendship->sender_id, 'follow', null, "$receiver->name accepted your friend request");
    }

    /**
     * Register the listeners for the subscriber.
     *
     * @return array<string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            PostLiked::class => 'handlePostLiked',
            CommentPosted::class => 'handleCommentPosted',
            CommentLiked::class => 'handleCommentLiked',
            PostReposted::class => 'handlePostReposted',
            FriendRequestSent::class => 'handleFriendRequestSent',
            FriendRequestAccepted::class => 'handleFriendRequestAccepted',
        ];
    }
}
