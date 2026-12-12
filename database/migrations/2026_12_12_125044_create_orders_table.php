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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('fulfillment_method', 20);
            $table->foreignId('pickup_point_id')->nullable()->constrained('pickup_points')->restrictOnDelete();
            $table->dateTime('pickup_scheduled_at')->nullable();
            $table->string('status', 30)->default('pending_payment')->index();
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('discount_total')->default(0);
            $table->unsignedBigInteger('grand_total');
            $table->string('customer_note', 255)->nullable();
            $table->dateTime('placed_at')->index();
            $table->dateTime('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};