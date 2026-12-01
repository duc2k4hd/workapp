<?php

declare(strict_types=1);

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->unsignedBigInteger('goal_id')->nullable()->index();
            $table->foreignId('parent_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->unsignedBigInteger('recurring_rule_id')->nullable();
            $table->string('occurrence_key', 32)->nullable();

            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->text('note')->nullable();

            $table->string('status', 30)->default(TaskStatus::Pending->value);
            $table->string('priority', 10)->default(TaskPriority::P3->value);

            $table->date('scheduled_date')->nullable();
            $table->date('original_scheduled_date')->nullable();
            $table->time('scheduled_start_time')->nullable();
            $table->time('scheduled_end_time')->nullable();
            $table->dateTime('deadline')->nullable();

            $table->unsignedInteger('estimated_minutes')->nullable();
            $table->unsignedInteger('actual_minutes')->default(0);

            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('archived_at')->nullable();

            $table->boolean('auto_rollover')->default(true);
            $table->unsignedInteger('rollover_count')->default(0);
            $table->boolean('is_pinned')->default(false);
            $table->integer('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['recurring_rule_id', 'occurrence_key'], 'tasks_recurring_occurrence_unique');
            $table->index(['user_id', 'scheduled_date', 'status', 'deleted_at'], 'tasks_user_sched_status_del_idx');
            $table->index(['user_id', 'deadline', 'status', 'deleted_at'], 'tasks_user_deadline_status_del_idx');
            $table->index(['user_id', 'project_id', 'status', 'deleted_at'], 'tasks_user_proj_status_del_idx');
            $table->index(['user_id', 'parent_id'], 'tasks_user_parent_idx');
            $table->index(['user_id', 'archived_at', 'deleted_at'], 'tasks_user_archived_del_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
