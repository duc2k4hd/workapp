<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->index(['user_id', 'completed_at', 'deleted_at'], 'tasks_user_completed_del_idx');
            $table->index(['user_id', 'deleted_at', 'archived_at', 'priority', 'status'], 'tasks_user_prio_status_idx');
            $table->index(['user_id', 'deleted_at', 'archived_at', 'rollover_count'], 'tasks_user_rollover_idx');
            $table->index(['user_id', 'deleted_at', 'updated_at'], 'tasks_user_updated_idx');
            $table->index(['auto_rollover', 'deleted_at', 'archived_at', 'status', 'user_id', 'scheduled_date'], 'tasks_rollover_cron_idx');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_unread_covering_idx');
        });

        Schema::table('user_settings', function (Blueprint $table): void {
            $table->index(
                ['email_notifications_enabled', 'daily_plan_reminder_enabled', 'daily_plan_reminder_time'],
                'user_settings_plan_reminder_idx'
            );
            $table->index(
                ['email_notifications_enabled', 'daily_incomplete_report_enabled', 'daily_incomplete_report_time'],
                'user_settings_incomplete_report_idx'
            );
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->index(['user_id', 'deleted_at', 'sort_order'], 'projects_user_nav_idx');
        });

        Schema::table('weekly_plan_tasks', function (Blueprint $table): void {
            $table->index(['assigned_date', 'weekly_plan_id', 'task_id'], 'weekly_plan_tasks_assigned_idx');
        });
    }

    public function down(): void
    {
        Schema::table('weekly_plan_tasks', function (Blueprint $table): void {
            $table->dropIndex('weekly_plan_tasks_assigned_idx');
        });

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropIndex('projects_user_nav_idx');
        });

        Schema::table('user_settings', function (Blueprint $table): void {
            $table->dropIndex('user_settings_plan_reminder_idx');
            $table->dropIndex('user_settings_incomplete_report_idx');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_unread_covering_idx');
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropIndex('tasks_user_completed_del_idx');
            $table->dropIndex('tasks_user_prio_status_idx');
            $table->dropIndex('tasks_user_rollover_idx');
            $table->dropIndex('tasks_user_updated_idx');
            $table->dropIndex('tasks_rollover_cron_idx');
        });
    }
};
