<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PostDeleted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $postId;
    public $userId;

    /**
     * Create a new event instance.
     */
    public function __construct($postId, $userId)
    {
        $this->postId = $postId;
        $this->userId = $userId;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        // Broadcast to the user's profile channel so profile feed updates
        // AND potentially a public channel or friends channel if we had one.
        // For now, let's broadcast to 'profile.{userId}' so the owner sees it disappear
        // and 'post.{postId}' (though post is gone, listeners might be there).
        // Better: Broadcast to a common feed channel? 
        // Feed is "polling", so we rely on that for main feed. 
        // But for "profile", we use 'profile.{userId}'.

        return [
            new Channel('profile.' . $this->userId),
            new Channel('post.' . $this->postId),
        ];
    }

    public function broadcastAs()
    {
        return 'post.deleted';
    }
}
