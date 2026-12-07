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
        Schema::create('manuscript_files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('manuscript_id')->constrained('manuscripts')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('file_type', 32);
            $table->string('storage_path', 1024);
            $table->timestamp('uploaded_at')->useCurrent();
            $table->timestamps();

            $table->index(['manuscript_id', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manuscript_files');
    }
};
