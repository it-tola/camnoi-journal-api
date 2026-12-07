<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->string('paper_code', 32)->unique();
            $table->foreignId('submitter_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('journal_id')->constrained()->restrictOnDelete();
            $table->foreignId('discipline_id')->constrained()->restrictOnDelete();
            $table->foreignId('conference_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('abstract');
            $table->string('keywords');
            $table->string('article_type', 32);
            $table->text('funding_declaration');
            $table->text('conflict_declaration');
            $table->text('ethics_declaration');
            $table->boolean('originality_confirmed')->default(false);
            $table->boolean('author_approval_confirmed')->default(false);
            $table->boolean('ethics_confirmed')->default(false);
            $table->string('status', 32)->default('submitted')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('submission_authors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('email');
            $table->string('institution');
            $table->string('department')->nullable();
            $table->string('orcid', 32)->nullable();
            $table->boolean('is_corresponding')->default(false);
            $table->unsignedInteger('author_order')->default(1);
            $table->timestamps();
        });

        Schema::create('submission_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->string('file_kind', 32);
            $table->string('file_name');
            $table->string('storage_key');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 32)->default('invited')->index();
            $table->string('recommendation', 32)->nullable();
            $table->text('comments_to_author')->nullable();
            $table->text('confidential_notes')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['submission_id', 'reviewer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('submission_files');
        Schema::dropIfExists('submission_authors');
        Schema::dropIfExists('submissions');
    }
};
