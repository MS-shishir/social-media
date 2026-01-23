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
        Schema::create('post_interactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // view, like, comment, share
            $table->float('weight')->default(1.0);
            $table->json('metadata')->nullable(); // view_duration, etc.
            $table->timestamps();

            // Indexes for performance
            $table->index(['post_id', 'user_id']); // For checking if user interacted
            $table->index(['post_id', 'created_at']); // For trending velocity
            // $table->index(['post_id', 'type', 'created_at']); // Optimized trending
            $table->unique(['user_id', 'post_id', 'type']); // App-level idempotency or strict DB constraint
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_interactions');
    }
};
