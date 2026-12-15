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
        Schema::create('channel_rates', function (Blueprint $table) {
            $table->string('channel', 20)->primary();
            $table->unsignedInteger('credits_per_unit');
            $table->unsignedInteger('unit_seconds')->nullable();
            $table->timestamps();
        });

        $now = now();

        DB::table('channel_rates')->insert([
            ['channel' => 'sms', 'credits_per_unit' => 1, 'unit_seconds' => null, 'created_at' => $now, 'updated_at' => $now],
            ['channel' => 'whatsapp', 'credits_per_unit' => 1, 'unit_seconds' => null, 'created_at' => $now, 'updated_at' => $now],
            ['channel' => 'otp', 'credits_per_unit' => 1, 'unit_seconds' => null, 'created_at' => $now, 'updated_at' => $now],
            ['channel' => 'voice_otp', 'credits_per_unit' => 5, 'unit_seconds' => null, 'created_at' => $now, 'updated_at' => $now],
            ['channel' => 'voice_call', 'credits_per_unit' => 5, 'unit_seconds' => 30, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('channel_rates');
    }
};
