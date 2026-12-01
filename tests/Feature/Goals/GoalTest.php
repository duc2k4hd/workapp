<?php

declare(strict_types=1);

namespace Tests\Feature\Goals;

use App\Enums\GoalHorizon;
use App\Enums\GoalProgressMode;
use App\Enums\TaskStatus;
use App\Models\Goal;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoalTest extends TestCase
{
    use RefreshDatabase;

    public function test_goal_computes_progress_accurately_for_all_three_modes(): void
    {
        $user = User::factory()->create();

        // 1. TaskCount mode (loại cancelled khỏi mẫu số)
        $taskGoal = Goal::factory()->create([
            'user_id' => $user->id,
            'progress_mode' => GoalProgressMode::TaskCount,
        ]);
        Task::factory()->create(['user_id' => $user->id, 'goal_id' => $taskGoal->id, 'status' => TaskStatus::Completed]);
        Task::factory()->create(['user_id' => $user->id, 'goal_id' => $taskGoal->id, 'status' => TaskStatus::Pending]);
        Task::factory()->create(['user_id' => $user->id, 'goal_id' => $taskGoal->id, 'status' => TaskStatus::Cancelled]);
        $this->assertSame(50.0, $taskGoal->progressPercent());

        // 2. Metric mode (DECIMAL)
        $metricGoal = Goal::factory()->create([
            'user_id' => $user->id,
            'progress_mode' => GoalProgressMode::Metric,
            'target_value' => 12,
            'current_value' => 3,
        ]);
        $this->assertSame(25.0, $metricGoal->progressPercent());

        // 3. Manual mode
        $manualGoal = Goal::factory()->create([
            'user_id' => $user->id,
            'progress_mode' => GoalProgressMode::Manual,
            'manual_progress' => 75,
        ]);
        $this->assertSame(75.0, $manualGoal->progressPercent());
    }

    public function test_goal_crud_milestones_task_linking_and_ownership(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        // Metric mode yêu cầu target_value > 0
        $this->actingAs($owner)->post(route('goals.store'), [
            'title' => 'Đọc sách',
            'horizon' => GoalHorizon::Yearly->value,
            'progress_mode' => GoalProgressMode::Metric->value,
            'target_value' => 0,
        ])->assertSessionHasErrors('target_value');

        $this->actingAs($owner)->post(route('goals.store'), [
            'title' => 'Đọc 12 cuốn sách',
            'horizon' => GoalHorizon::Yearly->value,
            'progress_mode' => GoalProgressMode::Metric->value,
            'target_value' => 12,
            'current_value' => 2,
            'unit' => 'cuốn',
        ])->assertRedirect();

        $goal = Goal::query()->where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($owner)->post(route('goals.milestones.store', $goal), [
            'title' => 'Đọc xong 6 cuốn giữa năm',
        ])->assertRedirect();

        $milestone = $goal->milestones()->firstOrFail();
        $this->actingAs($owner)->patch(route('goals.milestones.toggle', $milestone))->assertRedirect();
        $this->assertTrue($milestone->fresh()->is_completed);

        $task = Task::factory()->create(['user_id' => $owner->id]);
        $this->actingAs($owner)->post(route('goals.tasks.attach', $goal), ['task_id' => $task->id])->assertRedirect();
        $this->assertSame($goal->id, $task->fresh()->goal_id);

        // Người khác không được xem/sửa/xóa goal
        $this->actingAs($other)->get(route('goals.show', $goal))->assertForbidden();
        $this->actingAs($other)->delete(route('goals.destroy', $goal))->assertForbidden();

        // Xóa mục tiêu không làm mất task
        $this->actingAs($owner)->delete(route('goals.destroy', $goal))->assertRedirect(route('goals.index'));
        $this->assertSoftDeleted($goal);
        $this->assertNotSoftDeleted($task);
    }
}
