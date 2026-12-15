<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->unsignedSmallInteger('segment_count')->default(1)->after('recipient_count');
            $table->unsignedInteger('credits_per_recipient')->default(1)->after('segment_count');
            $table->unsignedInteger('delivered_count')->default(0)->after('failed_count');
            $table->unsignedInteger('undelivered_count')->default(0)->after('delivered_count');
        });

        // Existing campaigns were charged a flat rate per recipient.
        DB::table('messages')
            ->where('recipient_count', '>', 0)
            ->select(['id', 'credits_used', 'recipient_count'])
            ->orderBy('id')
            ->each(function (object $message): void {
                DB::table('messages')->where('id', $message->id)->update([
                    'credits_per_recipient' => max(1, intdiv((int) $message->credits_used, (int) $message->recipient_count)),
                ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn(['segment_count', 'credits_per_recipient', 'delivered_count', 'undelivered_count']);
        });
    }
};
