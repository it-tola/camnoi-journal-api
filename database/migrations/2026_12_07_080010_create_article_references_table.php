<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Reference list; position gives the IEEE number [1], [2], ...
        Schema::create('article_references', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('article_id')->constrained('articles')->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->text('raw_text');
            $table->string('doi')->nullable();
            $table->timestamps();

            $table->unique(['article_id', 'position']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            $table = DB::getTablePrefix().'article_references';
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT chk_article_references_position CHECK (position > 0)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('article_references');
    }
};
