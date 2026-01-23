<?php

namespace App\Jobs;

use App\Models\Message;
use App\Events\MessageSent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $messageData;

    /**
     * Create a new job instance.
     */
    public function __construct(array $messageData)
    {
        $this->messageData = $messageData;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Persist the message to the database
            $message = Message::create($this->messageData);

            // Broadcast the message after persistence (optional if done in controller)
            // But doing it here ensures the message exists in DB when receiver gets it.
            // However, for instant feel, we broadcast from the controller.
            // So we just save here.

            Log::info("Message persisted via Queue: UUID " . $message->uuid);
        } catch (\Exception $e) {
            Log::error("Failed to persist message via Queue: " . $e->getMessage());
            throw $e;
        }
    }
}
