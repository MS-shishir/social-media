<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Events\NotificationEvent;
use App\Jobs\ProcessNotification;
use Carbon\Carbon;

class NotificationService
{
    /**
     * Weights for different event types
     */
    protected $weights = [
        'like'    => 1,
        'follow'  => 2,
        'comment' => 3,
        'mention' => 4,
        'repost'  => 4,
    ];

    /**
     * Dispatch notification process
     */
    public function send($actor, $targetUserId, $type, $postId = null, $content = null)
    {
        if ($actor->id === $targetUserId) {
            return; // Don't notify self
        }

        // Dispatch job for async processing
        ProcessNotification::dispatch($actor->id, $targetUserId, $type, $postId, $content);
    }

    /**
     * Process and Create/Update notification logic (called from Job)
     */
    public function process($actorId, $targetUserId, $type, $postId = null, $content = null)
    {
        $actor = User::find($actorId);
        if (!$actor) return;

        // 1. Aggregation & Deduplication Logic
        // For likes and reposts, we aggregate. For comments/mentions, usually individual.
        $aggregatable = in_array($type, ['like', 'repost']);

        $existingNotification = null;
        if ($aggregatable) {
            $existingNotification = Notification::where('user_id', $targetUserId)
                ->where('type', $type)
                ->where('post_id', $postId)
                ->where('read_status', false)
                ->first();
        }

        if ($existingNotification) {
            $actorIds = $existingNotification->actor_ids;
            if (!in_array($actorId, $actorIds)) {
                $actorIds[] = $actorId;
                $existingNotification->actor_ids = $actorIds;

                // Update content for aggregation
                $count = count($actorIds);
                $actorNames = User::whereIn('id', array_slice($actorIds, -2))->pluck('name')->toArray();
                $lastActor = array_pop($actorNames);
                $firstActor = array_pop($actorNames);

                if ($count == 1) {
                    $newContent = "$lastActor liked your post";
                } elseif ($count == 2) {
                    $newContent = "$firstActor and $lastActor liked your post";
                } else {
                    $others = $count - 2;
                    $newContent = "$firstActor, $lastActor and $others others liked your post";
                }

                $existingNotification->content = $newContent;
                $existingNotification->score = $this->calculateScore($actor, $targetUserId, $type);
                $existingNotification->created_at = now(); // Move to top
                $existingNotification->save();

                $this->broadcast($existingNotification);
                return;
            } else {
                return; // Deduplication: user already in actor_ids
            }
        }

        // 2. Create New Notification
        $score = $this->calculateScore($actor, $targetUserId, $type);

        $initialContent = $content ?: $this->generateDefaultContent($actor->name, $type);

        $notification = Notification::create([
            'user_id' => $targetUserId,
            'type' => $type,
            'actor_ids' => [$actorId],
            'post_id' => $postId,
            'content' => $initialContent,
            'score' => $score,
            'read_status' => false,
        ]);

        $this->broadcast($notification);
    }

    /**
     * Scoring Algorithm
     */
    protected function calculateScore($actor, $targetUserId, $type)
    {
        $weight = $this->weights[$type] ?? 1;

        // Actor Relevance
        $relevance = 0.3; // Default for strangers
        $targetUser = User::find($targetUserId);

        if ($targetUser) {
            if ($targetUser->isFriendWith($actor->id)) {
                $relevance = 1.0;
            }
            // Add more logic for "Mutual Follower" if needed
        }

        // Recency is handled by ordering by created_at in API, 
        // but can be part of the score if we want global ranking.
        // For now: score = weight * relevance
        return $weight * $relevance;
    }

    protected function generateDefaultContent($actorName, $type)
    {
        switch ($type) {
            case 'like':
                return "$actorName liked your post";
            case 'comment':
                return "$actorName commented on your post";
            case 'follow':
                return "$actorName started following you";
            case 'mention':
                return "$actorName mentioned you in a post";
            case 'repost':
                return "$actorName reposted your post";
            default:
                return "$actorName interacted with you";
        }
    }

    protected function broadcast($notification)
    {
        broadcast(new NotificationEvent($notification))->toOthers();
    }
}
