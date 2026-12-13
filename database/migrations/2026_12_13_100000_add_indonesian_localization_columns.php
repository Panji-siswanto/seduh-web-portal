<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_id', 100)->nullable()->after('name');
            $table->text('description_id')->nullable()->after('description');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('name_id', 150)->nullable()->after('name');
            $table->string('short_description_id', 255)->nullable()->after('short_description');
            $table->text('description_id')->nullable()->after('description');
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->string('title_id', 150)->nullable()->after('title');
            $table->string('subtitle_id', 255)->nullable()->after('subtitle');
        });

        Schema::table('faq_categories', function (Blueprint $table) {
            $table->string('name_id', 80)->nullable()->after('name');
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->string('question_id', 255)->nullable()->after('question');
            $table->text('answer_id')->nullable()->after('answer');
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->text('value_id')->nullable()->after('value');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['name_id', 'description_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['name_id', 'short_description_id', 'description_id']);
        });

        Schema::table('banners', function (Blueprint $table) {
            $table->dropColumn(['title_id', 'subtitle_id']);
        });

        Schema::table('faq_categories', function (Blueprint $table) {
            $table->dropColumn(['name_id']);
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->dropColumn(['question_id', 'answer_id']);
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['value_id']);
        });
    }
};
