<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Purchases are sales records: they stay when a customer deletes their account, with the
     * buyer's name and email kept on the purchase itself.
     */
    public function up(): void
    {
        Schema::table('sms_purchases', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('sms_purchases', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->string('buyer_name')->nullable()->after('user_id');
            $table->string('buyer_email')->nullable()->after('buyer_name');
            $table->index(['status', 'created_at']);
        });

        DB::table('sms_purchases')->whereNotNull('user_id')->orderBy('id')->chunkById(500, function ($purchases): void {
            $users = DB::table('users')->whereIn('id', $purchases->pluck('user_id'))->get(['id', 'name', 'email'])->keyBy('id');

            foreach ($purchases as $purchase) {
                $user = $users->get($purchase->user_id);

                if ($user !== null) {
                    DB::table('sms_purchases')->where('id', $purchase->id)->update(['buyer_name' => $user->name, 'buyer_email' => $user->email]);
                }
            }
        });
    }

    public function down(): void
    {
        DB::table('sms_purchases')->whereNull('user_id')->delete();

        Schema::table('sms_purchases', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn(['buyer_name', 'buyer_email']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('sms_purchases', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
