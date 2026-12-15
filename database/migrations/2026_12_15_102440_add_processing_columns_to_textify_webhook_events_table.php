<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep each event's body until it is processed, so an event that cannot be matched yet is retried, never lost.
     */
    public function up(): void
    {
        Schema::table('textify_webhook_events', function (Blueprint $table) {
            $table->json('payload')->nullable()->after('entity');
            $table->unsignedSmallInteger('attempts')->default(0)->after('payload');
            $table->timestamp('processed_at')->nullable()->after('attempts');
            $table->index(['processed_at', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('textify_webhook_events', function (Blueprint $table) {
            $table->dropIndex(['processed_at', 'created_at']);
            $table->dropColumn(['payload', 'attempts', 'processed_at']);
        });
    }
};
