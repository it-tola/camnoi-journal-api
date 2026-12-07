<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('journal_id')->constrained()->restrictOnDelete();
            $table->foreignId('discipline_id')->constrained()->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('abstract');
            $table->string('authors_display');
            $table->string('primary_affiliation');
            $table->string('doi')->unique();
            $table->unsignedInteger('citations_count')->default(0)->index();
            $table->boolean('open_access')->default(true)->index();
            $table->timestamp('published_on')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('publication_tags', function (Blueprint $table) {
            $table->foreignId('publication_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['publication_id', 'tag_id']);
        });

        Schema::create('conference_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conference_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('submission_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('email');
            $table->string('institution');
            $table->string('country');
            $table->string('participant_category', 32);
            $table->string('attendance_mode', 32);
            $table->decimal('fee_amount', 10, 2);
            $table->string('payment_status', 32)->default('pending')->index();
            $table->boolean('privacy_consent')->default(false);
            $table->timestamp('registered_at')->nullable();
            $table->timestamps();

            $table->unique(['conference_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conference_registrations');
        Schema::dropIfExists('publication_tags');
        Schema::dropIfExists('publications');
    }
};
