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
        // Author details are stored per paper because affiliations change over time.
        Schema::create('manuscript_authors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('manuscript_id')->constrained('manuscripts')->cascadeOnDelete();
            $table->unsignedInteger('author_order');
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('given_name');
            $table->string('family_name');
            $table->text('affiliation')->nullable();
            $table->boolean('is_corresponding')->default(false);
            $table->timestamps();

            $table->unique(['manuscript_id', 'author_order']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            $table = DB::getTablePrefix().'manuscript_authors';
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT chk_manuscript_authors_order CHECK (author_order > 0)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manuscript_authors');
    }
};
