<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CleanupExpiredStories extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stories:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete expired stories (older than 24 hours)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $deleted = \App\Models\Story::where('expires_at', '<', now())->delete();

        $this->info("Deleted {$deleted} expired stories.");

        return 0;
    }
}
