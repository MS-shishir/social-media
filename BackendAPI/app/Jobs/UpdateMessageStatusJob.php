<?php

namespace App\Jobs;

use App\Models\Message;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class UpdateMessageStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $messageUuid;
    protected $status;
    protected $extra;

    /**
     * Create a new job instance.
     */
    public function __construct(string $messageUuid, string $status, array $extra = [])
    {
        $this->messageUuid = $messageUuid;
        $this->status = $status;
        $this->extra = $extra;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $message = Message::where('uuid', $this->messageUuid)->first();

            if ($message) {
                $updateData = ['status' => $this->status];

                if ($this->status === 'seen') {
                    $updateData['read_at'] = now();
                }

                $message->update($updateData);
                Log::info("Message status updated via Queue: UUID {$this->messageUuid} -> {$this->status}");
            } else {
                // If message isn't in DB yet (race condition), we might want to retry
                // or handle it by checking if it appears later.
                // For now, we'll just log a warning.
                Log::warning("Message not found for status update: UUID " . $this->messageUuid);
            }
        } catch (\Exception $e) {
            Log::error("Failed to update message status via Queue: " . $e->getMessage());
            throw $e;
        }
    }
}
