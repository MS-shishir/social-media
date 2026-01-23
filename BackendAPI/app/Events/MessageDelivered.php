<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageDelivered implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $data;

    /**
     * Create a new event instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $conversationId = is_array($this->data) ? $this->data['conversation_id'] : $this->data->conversation_id;
        return [
            new PrivateChannel('chat.' . $conversationId),
        ];
    }

    public function broadcastWith()
    {
        return is_array($this->data) ? $this->data : [
            'uuid' => $this->data->uuid,
            'status' => 'delivered',
            'conversation_id' => $this->data->conversation_id,
        ];
    }

    public function broadcastAs()
    {
        return 'MessageDelivered';
    }
}
