<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('textify_customer_id', 'provider_customer_id');
        });

        Schema::table('sms_purchases', function (Blueprint $table) {
            $table->renameColumn('textify_purchase_id', 'provider_purchase_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('provider_customer_id', 'textify_customer_id');
        });

        Schema::table('sms_purchases', function (Blueprint $table) {
            $table->renameColumn('provider_purchase_id', 'textify_purchase_id');
        });
    }
};
