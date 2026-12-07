<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conferences', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('full_name');
            $table->text('tagline')->nullable();
            $table->string('venue');
            $table->string('format');
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamp('registration_closes_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('important_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conference_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('date_display');
            $table->date('due_date')->nullable();
            $table->string('status', 32)->default('upcoming');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('program_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conference_id')->constrained()->cascadeOnDelete();
            $table->string('day_key', 32);
            $table->string('day_label');
            $table->date('session_date')->nullable();
            $table->string('start_time', 16);
            $table->string('title');
            $table->string('speaker');
            $table->string('session_type', 32);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('committee_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conference_id')->constrained()->cascadeOnDelete();
            $table->string('group_type', 32)->index();
            $table->string('name');
            $table->string('role');
            $table->string('affiliation');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conference_id')->nullable()->constrained()->nullOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category', 64)->index();
            $table->text('summary');
            $table->json('body');
            $table->timestamp('published_on')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('news_articles');
        Schema::dropIfExists('committee_members');
        Schema::dropIfExists('program_sessions');
        Schema::dropIfExists('important_dates');
        Schema::dropIfExists('conferences');
    }
};
