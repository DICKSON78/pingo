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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('signed_in_with_google')->default(false)->after('avatar_url');
        });

        // Only a Google sign-in ever sets a profile photo, so those accounts have used Google.
        DB::table('users')->whereNotNull('avatar_url')->update(['signed_in_with_google' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('signed_in_with_google');
        });
    }
};
