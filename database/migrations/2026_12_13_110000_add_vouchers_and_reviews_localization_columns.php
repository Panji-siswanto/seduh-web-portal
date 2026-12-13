<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add nullable Indonesian (_id) localization columns for Admin-managed
     * promo vouchers and customer/booth reviews.
     */
    public function up(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->string('name_id', 120)->nullable()->after('name');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->string('reviewer_role_id', 80)->nullable()->after('reviewer_role');
            $table->text('comment_id')->nullable()->after('comment');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', function (Blueprint $table) {
            $table->dropColumn('name_id');
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['reviewer_role_id', 'comment_id']);
        });
    }
};
