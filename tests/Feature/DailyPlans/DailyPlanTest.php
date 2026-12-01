<?php

declare(strict_types=1);

namespace Tests\Feature\DailyPlans;

use App\Enums\PlanStatus;
use App\Enums\TaskStatus;
use App\Models\DailyPlan;
use App\Models\Task;
use App\Models\User;
use App\Services\DailyPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_date_has_no_plan_and_draft_is_unique_per_day(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('daily-plan.index', ['date' => '2026-12-01']))
            ->assertOk()
            ->assertSee('Chưa lập kế hoạch')
            ->assertSee('Chưa có dữ liệu');

        $this->actingAs($user)
            ->post(route('daily-plan.ensure'), ['planned_date' => '2026-12-01'])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('daily-plan.ensure'), ['planned_date' => '2026-12-01'])
            ->assertRedirect();

        $this->assertSame(1, DailyPlan::query()->where('user_id', $user->id)->whereDate('planned_date', '2026-12-01')->count());
    }

    public function test_confirm_plan_marks_later_added_tasks_as_unplanned_and_enforces_top_3_limit(): void
    {
        $user = User::factory()->create();
        $inboxTask = Task::factory()->create(['user_id' => $user->id, 'title' => 'Việc từ Inbox']);

        $this->actingAs($user)->post(route('daily-plan.tasks.add'), [
            'planned_date' => '2026-12-01',
            'task_id' => $inboxTask->id,
            'source' => 'inbox',
            'is_top_priority' => true,
        ])->assertRedirect();

        $plan = DailyPlan::query()->where('user_id', $user->id)->whereDate('planned_date', '2026-12-01')->firstOrFail();
        $this->assertSame(PlanStatus::Draft, $plan->status);
        $this->assertSame('2026-12-01', $inboxTask->fresh()->scheduled_date?->toDateString());
        $this->assertSame(1, Task::query()->where('user_id', $user->id)->count());

        $this->actingAs($user)->post(route('daily-plan.confirm'), [
            'planned_date' => '2026-12-01',
            'main_goal' => 'Hoàn tất Phase 3',
        ])->assertRedirect();

        $plan->refresh();
        $this->assertSame(PlanStatus::Confirmed, $plan->status);
        $this->assertNotNull($plan->confirmed_at);

        // Thêm việc sau khi đã xác nhận -> phát sinh (is_unplanned = true)
        $this->actingAs($user)->post(route('daily-plan.tasks.add'), [
            'planned_date' => '2026-12-01',
            'title' => 'Việc phát sinh 1',
            'is_top_priority' => true,
        ])->assertRedirect();

        $this->actingAs($user)->post(route('daily-plan.tasks.add'), [
            'planned_date' => '2026-12-01',
            'title' => 'Việc phát sinh 2',
            'is_top_priority' => true,
        ])->assertRedirect();

        $unplannedTask = Task::query()->where('title', 'Việc phát sinh 1')->firstOrFail();
        $this->assertTrue($plan->items()->where('task_id', $unplannedTask->id)->firstOrFail()->is_unplanned);

        // Vượt quá Top 3 ưu tiên -> lỗi validation
        $this->actingAs($user)->post(route('daily-plan.tasks.add'), [
            'planned_date' => '2026-12-01',
            'title' => 'Việc thứ 4 muốn vào Top 3',
            'is_top_priority' => true,
        ])->assertSessionHasErrors('is_top_priority');
    }

    public function test_completion_rate_excludes_cancelled_and_closed_snapshot_preserves_history(): void
    {
        $user = User::factory()->create();
        $tDone = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Completed, 'completed_at' => now()]);
        $tPending = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Pending]);
        $tCancelled = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Cancelled]);

        $service = app(DailyPlanService::class);
        $plan = $service->getOrCreateDraft($user, '2026-12-01');
        $service->addExistingTask($user, $plan, $tDone);
        $service->addExistingTask($user, $plan, $tPending);
        $service->addExistingTask($user, $plan, $tCancelled);

        // 1 completed / (1 completed + 1 pending) = 50%, loại cancelled khỏi mẫu số
        $statsBeforeClose = $service->computeStats($plan->fresh());
        $this->assertSame(2, $statsBeforeClose['valid_total']);
        $this->assertSame(1, $statsBeforeClose['cancelled_count']);
        $this->assertSame(50.0, $statsBeforeClose['completion_rate']);

        $this->actingAs($user)->post(route('daily-plan.close'), [
            'planned_date' => '2026-12-01',
            'closing_summary' => 'Ổn định',
            'self_rating' => 4,
        ])->assertRedirect();

        $closedPlan = $plan->fresh();
        $this->assertSame(PlanStatus::Closed, $closedPlan->status);

        // Hôm sau hoàn thành tPending hoặc mở lại tDone -> lịch sử ngày 01/12 không được sai lệch
        $tPending->update(['status' => TaskStatus::Completed, 'completed_at' => now()]);
        $tDone->update(['status' => TaskStatus::Pending, 'completed_at' => null]);

        $statsAfterMutation = $service->computeStats($closedPlan);
        $this->assertSame(50.0, $statsAfterMutation['completion_rate']);
        $this->assertSame(1, $statsAfterMutation['completed_count']);

        // Sửa thông tin sau khi đã đóng -> phải ghi log daily_plan.closed_edited
        $this->actingAs($user)->put(route('daily-plan.update', $closedPlan), [
            'closing_summary' => 'Chỉnh sửa sau tổng kết',
        ])->assertRedirect();

        $this->assertDatabaseHas('task_activities', [
            'subject_type' => DailyPlan::class,
            'subject_id' => $closedPlan->id,
            'action' => 'daily_plan.closed_edited',
        ]);
    }

    public function test_rest_day_history_and_ownership_protection(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post(route('daily-plan.rest-day'), [
            'planned_date' => '2026-12-06',
            'note' => 'Chủ nhật nghỉ ngơi',
        ])->assertRedirect();

        $plan = DailyPlan::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame(PlanStatus::RestDay, $plan->status);

        $this->actingAs($owner)
            ->get(route('daily-plan.history'))
            ->assertOk()
            ->assertSee('06/12/2026')
            ->assertSee('Ngày Nghỉ');

        $this->actingAs($other)
            ->put(route('daily-plan.update', $plan), ['note' => 'Hack'])
            ->assertForbidden();
    }
}
