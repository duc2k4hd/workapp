<?php

declare(strict_types=1);

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('default_task_status', 30)->default(TaskStatus::Pending->value);
            $table->string('default_task_priority', 10)->default(TaskPriority::P3->value);
            $table->boolean('auto_rollover_enabled')->default(true);
            $table->boolean('rollover_on_weekends')->default(true);
            $table->json('working_days')->nullable();
            $table->boolean('auto_complete_parent')->default(false);
            $table->unsignedSmallInteger('default_estimated_minutes')->nullable();
            $table->unsignedTinyInteger('week_start_day')->default(1);
            $table->string('density_mode', 20)->default('comfortable');
            $table->boolean('sidebar_collapsed')->default(false);
            $table->string('default_view', 20)->default('list');
            $table->string('default_landing_route', 50)->default('dashboard');
            $table->unsignedSmallInteger('trash_retention_days')->default(30);
            $table->boolean('email_notifications_enabled')->default(true);
            $table->boolean('daily_plan_reminder_enabled')->default(true);
            $table->string('daily_plan_reminder_time', 5)->default('08:00');
            $table->boolean('daily_incomplete_report_enabled')->default(true);
            $table->string('daily_incomplete_report_time', 5)->default('22:00');
            $table->json('dashboard_widgets')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};
