<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->string('mode', 20)->default('timer');
            $table->dateTime('started_at');
            $table->dateTime('paused_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->unsignedInteger('accumulated_seconds')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedSmallInteger('pomodoro_minutes')->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_manual_edited')->default(false);
            $table->timestamps();

            $table->index(['user_id', 'ended_at'], 'time_entries_user_ended_idx');
            $table->index(['user_id', 'started_at'], 'time_entries_user_started_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_entries');
    }
};
