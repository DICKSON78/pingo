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
        Schema::create('sms_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('textify_purchase_id')->nullable()->unique();
            $table->string('bundle_name')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('pending');
            $table->string('customer_phone_number')->nullable();
            $table->string('reference')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_purchases');
    }
};
