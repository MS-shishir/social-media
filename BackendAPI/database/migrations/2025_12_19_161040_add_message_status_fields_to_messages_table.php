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
        Schema::table('messages', function (Blueprint $table) {
            $table->enum('type', ['text', 'image', 'file'])->default('text')->after('content');
            $table->enum('status', ['sent', 'delivered', 'seen'])->default('sent')->after('type');
            $table->string('uuid')->unique()->nullable()->after('id');
            $table->enum('priority', ['high', 'medium', 'low'])->default('medium')->after('status');

            // Add indexes for performance
            $table->index(['conversation_id', 'created_at']);
            $table->index('uuid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['conversation_id', 'created_at']);
            $table->dropIndex(['uuid']);
            $table->dropColumn(['type', 'status', 'uuid', 'priority']);
        });
    }
};
