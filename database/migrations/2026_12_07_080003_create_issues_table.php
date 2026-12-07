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
        Schema::create('issues', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('journal_id')->constrained('journals');
            $table->unsignedInteger('volume');
            $table->unsignedInteger('number');
            $table->date('pub_date');
            $table->timestamps();

            $table->unique(['journal_id', 'volume', 'number']);
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
            $table = DB::getTablePrefix().'issues';
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT chk_issues_volume CHECK (volume > 0)");
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT chk_issues_number CHECK (number > 0)");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('issues');
    }
};
