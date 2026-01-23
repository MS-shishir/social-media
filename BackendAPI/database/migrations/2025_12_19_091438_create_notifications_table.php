<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Receiver
            $table->string('type'); // like, comment, follow, mention, repost
            $table->json('actor_ids'); // Array of user IDs who triggered this (for aggregation)
            $table->foreignId('post_id')->nullable()->constrained()->onDelete('cascade');
            $table->text('content')->nullable();
            $table->boolean('read_status')->default(false);
            $table->float('score')->default(0);
            $table->timestamps();

            // Indexes for ranking and aggregation
            $table->index(['user_id', 'read_status', 'created_at']);
            $table->index(['user_id', 'score', 'created_at']); // for ranking
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
