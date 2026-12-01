<?php

declare(strict_types=1);

use App\Enums\DailyPlanTaskSource;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_plan_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_plan_id')->constrained('daily_plans')->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->string('source', 30)->default(DailyPlanTaskSource::Manual->value);
            $table->boolean('is_top_priority')->default(false);
            $table->boolean('is_unplanned')->default(false);
            $table->integer('sort_order')->default(0);
            $table->string('end_of_day_status', 20)->nullable();
            $table->dateTime('completed_at_in_plan')->nullable();
            $table->date('rolled_over_to_date')->nullable();
            $table->timestamps();

            $table->unique(['daily_plan_id', 'task_id'], 'daily_plan_tasks_plan_task_unique');
            $table->index(['task_id', 'daily_plan_id'], 'daily_plan_tasks_task_plan_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_plan_tasks');
    }
};
