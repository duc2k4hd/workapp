<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PlanStatus;
use App\Models\DailyPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyPlan>
 */
class DailyPlanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'planned_date' => now()->toDateString(),
            'main_goal' => null,
            'note' => null,
            'status' => PlanStatus::Draft,
        ];
    }
}
