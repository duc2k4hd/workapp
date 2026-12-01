<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduler_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('command_name', 80);
            $table->string('run_key', 120);
            $table->string('status', 20)->default('running');
            $table->unsignedInteger('processed_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('meta')->nullable();
            $table->dateTime('started_at');
            $table->dateTime('finished_at')->nullable();

            $table->unique(['command_name', 'run_key'], 'scheduler_runs_command_key_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduler_runs');
    }
};
