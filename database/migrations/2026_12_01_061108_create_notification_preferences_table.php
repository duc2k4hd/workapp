<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('deadline_reminder_enabled')->default(true);
            $table->unsignedSmallInteger('deadline_reminder_minutes_before')->default(60);
            $table->boolean('overdue_reminder_enabled')->default(true);
            $table->boolean('repeated_rollover_alert_enabled')->default(true);
            $table->boolean('weekly_report_enabled')->default(true);
            $table->boolean('monthly_report_enabled')->default(true);
            $table->boolean('weekly_plan_reminder_enabled')->default(false);
            $table->boolean('monthly_plan_reminder_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
