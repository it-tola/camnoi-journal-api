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
        Schema::create('keywords', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('term')->unique();
            $table->timestamps();
        });

        Schema::create('manuscript_keywords', function (Blueprint $table) {
            $table->foreignUuid('manuscript_id')->constrained('manuscripts')->cascadeOnDelete();
            $table->foreignUuid('keyword_id')->constrained('keywords');

            $table->primary(['manuscript_id', 'keyword_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manuscript_keywords');
        Schema::dropIfExists('keywords');
    }
};
