<?php

declare(strict_types=1);

use App\Enums\PlanStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('planned_date');
            $table->string('main_goal', 255)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default(PlanStatus::Draft->value);
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->text('closing_summary')->nullable();
            $table->unsignedTinyInteger('self_rating')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'planned_date'], 'daily_plans_user_date_unique');
            $table->index(['user_id', 'status'], 'daily_plans_user_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_plans');
    }
};
