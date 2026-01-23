<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PostReposted implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $postId;
    public $repostCount;
    public $isReposted; // Status for the specific user who triggered it (optional, mainly for them)

    /**
     * Create a new event instance.
     */
    public function __construct($postId, $repostCount)
    {
        $this->postId = $postId;
        $this->repostCount = $repostCount;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('post.' . $this->postId),
        ];
    }
    public function broadcastAs()
    {
        return 'post.reposted';
    }
}
