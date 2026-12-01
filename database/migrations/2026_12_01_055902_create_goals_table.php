<?php

declare(strict_types=1);

use App\Enums\GoalHorizon;
use App\Enums\GoalProgressMode;
use App\Enums\GoalStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->text('reason')->nullable();
            $table->string('horizon', 20)->default(GoalHorizon::Monthly->value);
            $table->date('start_date')->nullable();
            $table->date('deadline')->nullable();
            $table->text('success_criteria')->nullable();
            $table->string('progress_mode', 20)->default(GoalProgressMode::TaskCount->value);
            $table->decimal('target_value', 12, 2)->nullable();
            $table->decimal('current_value', 12, 2)->default(0);
            $table->string('unit', 30)->nullable();
            $table->unsignedTinyInteger('manual_progress')->default(0);
            $table->string('status', 20)->default(GoalStatus::Active->value);
            $table->text('evaluation_note')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'horizon', 'status', 'deleted_at'], 'goals_user_horizon_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};
