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
        Schema::table('voice_callouts', function (Blueprint $table) {
            $table->unsignedInteger('credits_reserved')->default(0)->after('reserved');
            $table->unsignedInteger('credits_charged')->nullable()->after('credits_reserved');
            $table->timestamp('settled_at')->nullable()->after('credits_charged');
            $table->index(['settled_at', 'created_at']);
        });

        Schema::table('voice_otps', function (Blueprint $table) {
            $table->unsignedInteger('credits_charged')->default(0)->after('result');
            $table->timestamp('refunded_at')->nullable()->after('credits_charged');
        });

        Schema::table('otp_requests', function (Blueprint $table) {
            $table->unsignedInteger('credits_charged')->default(0)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voice_callouts', function (Blueprint $table) {
            $table->dropIndex(['settled_at', 'created_at']);
            $table->dropColumn(['credits_reserved', 'credits_charged', 'settled_at']);
        });

        Schema::table('voice_otps', function (Blueprint $table) {
            $table->dropColumn(['credits_charged', 'refunded_at']);
        });

        Schema::table('otp_requests', function (Blueprint $table) {
            $table->dropColumn('credits_charged');
        });
    }
};
