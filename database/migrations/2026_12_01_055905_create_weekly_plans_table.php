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
        Schema::create('weekly_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start_date');
            $table->date('week_end_date');
            $table->string('main_goal', 255)->nullable();
            $table->text('note')->nullable();
            $table->string('status', 20)->default(PlanStatus::Draft->value);
            $table->text('closing_summary')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'week_start_date'], 'weekly_plans_user_start_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_plans');
    }
};
