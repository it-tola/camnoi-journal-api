<?php

use App\Enums\ManuscriptStatus;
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
        Schema::create('manuscripts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('journal_id')->constrained('journals');
            $table->foreignUuid('submitter_id')->constrained('users');
            $table->text('title');
            $table->text('abstract');
            $table->string('status', 32)->default(ManuscriptStatus::Draft->value);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['journal_id', 'status']);

            if (in_array(DB::getDriverName(), ['mysql', 'mariadb', 'pgsql'], true)) {
                $table->fullText(['title', 'abstract']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('manuscripts');
    }
};
