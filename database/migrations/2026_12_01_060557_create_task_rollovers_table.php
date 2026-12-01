<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_rollovers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->string('trigger_type', 20)->default('auto');
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['task_id', 'from_date', 'to_date'], 'task_rollovers_unique_transition');
            $table->index(['user_id', 'to_date'], 'task_rollovers_user_to_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_rollovers');
    }
};
