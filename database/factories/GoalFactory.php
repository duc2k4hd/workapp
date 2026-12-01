<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\GoalHorizon;
use App\Enums\GoalProgressMode;
use App\Enums\GoalStatus;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Goal>
 */
class GoalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => null,
            'horizon' => GoalHorizon::Monthly,
            'progress_mode' => GoalProgressMode::TaskCount,
            'status' => GoalStatus::Active,
            'current_value' => 0,
            'manual_progress' => 0,
        ];
    }
}
