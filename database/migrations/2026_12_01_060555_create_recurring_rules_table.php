<?php

declare(strict_types=1);

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('goal_id')->nullable()->constrained('goals')->nullOnDelete();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('priority', 10)->default(TaskPriority::P3->value);
            $table->unsignedInteger('estimated_minutes')->nullable();

            $table->string('frequency', 30)->default(RecurrenceFrequency::Daily->value);
            $table->unsignedSmallInteger('interval_value')->default(1);
            $table->json('days_of_week')->nullable();
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->unsignedTinyInteger('month_of_year')->nullable();
            $table->string('month_end_policy', 20)->default('last_day');

            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedInteger('max_occurrences')->nullable();
            $table->unsignedInteger('generated_count')->default(0);

            $table->boolean('skip_if_previous_incomplete')->default(false);
            $table->boolean('is_paused')->default(false);
            $table->boolean('auto_rollover')->default(true);
            $table->date('last_generated_date')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'is_paused', 'deleted_at'], 'recurring_rules_user_paused_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_rules');
    }
};
