<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_reminders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->dateTime('remind_at');
            $table->string('channel', 20)->default('both');
            $table->string('status', 20)->default('pending');
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'remind_at'], 'task_reminders_status_remind_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_reminders');
    }
};
