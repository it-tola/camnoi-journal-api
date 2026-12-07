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
        Schema::create('articles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('manuscript_id')->unique()->constrained('manuscripts');
            $table->foreignUuid('issue_id')->constrained('issues');
            $table->string('doi')->nullable()->unique();
            $table->unsignedInteger('first_page')->nullable();
            $table->unsignedInteger('last_page')->nullable();
            $table->date('published_at');
            $table->timestamps();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            $table = DB::getTablePrefix().'articles';
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT chk_articles_pages CHECK (last_page IS NULL OR first_page IS NULL OR last_page >= first_page)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
