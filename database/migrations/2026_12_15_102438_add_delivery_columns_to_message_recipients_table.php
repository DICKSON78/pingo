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
        Schema::table('message_recipients', function (Blueprint $table) {
            $table->string('error_code', 50)->nullable()->after('error');
            $table->timestamp('delivered_at')->nullable()->after('sent_at');
            $table->timestamp('status_updated_at')->nullable()->after('delivered_at');
            $table->index('gateway_message_id');
            $table->index(['phone_number', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('message_recipients', function (Blueprint $table) {
            $table->dropIndex(['gateway_message_id']);
            $table->dropIndex(['phone_number', 'status']);
            $table->dropColumn(['error_code', 'delivered_at', 'status_updated_at']);
        });
    }
};
