<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $notification;
    public $actors_data;

    /**
     * Create a new event instance.
     */
    public function __construct($notification)
    {
        $this->notification = $notification->load('user');

        // Manually populate actors_data for real-time payload (limit to 3)
        $recentActorIds = array_slice($notification->actor_ids ?? [], -3);
        $this->actors_data = \App\Models\User::whereIn('id', $recentActorIds)
            ->select('id', 'name', 'avatar', 'username')
            ->get()
            ->toArray();
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->notification->user_id . '.notifications'),
        ];
    }

    public function broadcastAs()
    {
        return 'notification.received';
    }
}
