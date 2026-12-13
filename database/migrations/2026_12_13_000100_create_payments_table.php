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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('midtrans_order_id', 50)->unique();
            $table->string('snap_token', 255)->nullable();
            $table->string('snap_redirect_url', 255)->nullable();
            $table->string('transaction_id', 64)->nullable()->unique();
            $table->string('payment_type', 30)->nullable();
            $table->unsignedBigInteger('gross_amount');
            $table->string('transaction_status', 20)->default('pending')->index();
            $table->string('fraud_status', 20)->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
