<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessNotification implements ShouldQueue
{
    use Queueable;

    public $actorId;
    public $targetUserId;
    public $type;
    public $postId;
    public $content;

    /**
     * Create a new job instance.
     */
    public function __construct($actorId, $targetUserId, $type, $postId = null, $content = null)
    {
        $this->actorId = $actorId;
        $this->targetUserId = $targetUserId;
        $this->type = $type;
        $this->postId = $postId;
        $this->content = $content;
    }

    /**
     * Execute the job.
     */
    public function handle(\App\Services\NotificationService $service): void
    {
        $service->process($this->actorId, $this->targetUserId, $this->type, $this->postId, $this->content);
    }
}
