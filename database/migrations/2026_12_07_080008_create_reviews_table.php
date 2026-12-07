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
        Schema::create('reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('manuscript_id')->constrained('manuscripts')->cascadeOnDelete();
            $table->foreignUuid('reviewer_id')->constrained('users');
            $table->unsignedInteger('round')->default(1);
            $table->timestamp('invited_at')->useCurrent();
            $table->date('due_date')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('recommendation', 32)->nullable();
            $table->text('comments_author')->nullable();
            $table->text('comments_editor')->nullable();
            $table->timestamps();

            $table->unique(['manuscript_id', 'reviewer_id', 'round']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
