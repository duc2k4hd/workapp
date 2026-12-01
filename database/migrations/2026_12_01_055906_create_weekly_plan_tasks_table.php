<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_plan_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('weekly_plan_id')->constrained('weekly_plans')->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->date('assigned_date')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['weekly_plan_id', 'task_id'], 'weekly_plan_tasks_plan_task_unique');
            $table->index(['weekly_plan_id', 'assigned_date'], 'weekly_plan_tasks_plan_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_plan_tasks');
    }
};
