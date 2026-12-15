<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * "Remember me" was removed so sessions always end after the idle timeout.
     * Clearing the stored tokens invalidates every remember cookie already in a browser.
     */
    public function up(): void
    {
        DB::table('users')->whereNotNull('remember_token')->update(['remember_token' => null]);
    }

    /**
     * Reverse the migrations.
     *
     * Cleared tokens cannot be restored; users simply sign in again.
     */
    public function down(): void
    {
        //
    }
};
