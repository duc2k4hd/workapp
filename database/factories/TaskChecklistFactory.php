<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Task;
use App\Models\TaskChecklist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskChecklist>
 */
class TaskChecklistFactory extends Factory
{
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'content' => fake()->sentence(4),
            'note' => null,
            'is_completed' => false,
            'completed_at' => null,
            'sort_order' => 0,
        ];
    }
}
