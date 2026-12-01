<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => null,
            'note' => null,
            'status' => TaskStatus::Pending,
            'priority' => TaskPriority::P3,
            'scheduled_date' => null,
            'original_scheduled_date' => null,
            'deadline' => null,
            'estimated_minutes' => 30,
            'actual_minutes' => 0,
            'auto_rollover' => true,
            'rollover_count' => 0,
            'is_pinned' => false,
            'sort_order' => 0,
        ];
    }
}
