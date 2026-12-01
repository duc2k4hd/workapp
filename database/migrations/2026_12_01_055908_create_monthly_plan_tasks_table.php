<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_plan_tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('monthly_plan_id')->constrained('monthly_plans')->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->unsignedTinyInteger('target_week_number')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['monthly_plan_id', 'task_id'], 'monthly_plan_tasks_plan_task_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_plan_tasks');
    }
};
