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
        Schema::table('conversations', function (Blueprint $table) {
            $table->string('name')->nullable()->after('type');
            $table->string('avatar')->nullable()->after('name');
        });

        Schema::table('conversation_user', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('conversation_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['name', 'avatar']);
        });

        Schema::table('conversation_user', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
