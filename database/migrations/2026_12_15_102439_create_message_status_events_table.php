<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An append-only history of every status a recipient's message reached.
     */
    public function up(): void
    {
        Schema::create('message_status_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_recipient_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->string('provider_status', 50)->nullable();
            $table->timestamp('occurred_at');
            $table->index(['message_recipient_id', 'occurred_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_status_events');
    }
};
