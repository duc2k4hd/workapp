<?php

declare(strict_types=1);

namespace Tests\Feature\Planning;

use App\Enums\PlanStatus;
use App\Enums\TaskStatus;
use App\Models\MonthlyPlan;
use App\Models\Task;
use App\Models\User;
use App\Models\WeeklyPlan;
use App\Services\DailyPlanService;
use App\Services\MonthlyPlanService;
use App\Services\WeeklyPlanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeeklyAndMonthlyPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_plan_starts_on_monday_syncs_task_date_and_avoids_duplicate_counting(): void
    {
        $user = User::factory()->create();

        // 2026-12-03 là Thứ Năm -> chuẩn hóa về Thứ Hai 2026-11-30 .. Chủ Nhật 2026-12-06
        $this->actingAs($user)
            ->post(route('weekly-plan.ensure'), ['week_date' => '2026-12-03'])
            ->assertRedirect();

        $weekPlan = WeeklyPlan::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('2026-11-30', $weekPlan->week_start_date->toDateString());
        $this->assertSame('2026-12-06', $weekPlan->week_end_date->toDateString());

        $task = Task::factory()->create(['user_id' => $user->id, 'title' => 'Task tuần']);

        $this->actingAs($user)->post(route('weekly-plan.tasks.add'), [
            'week_date' => '2026-11-30',
            'task_id' => $task->id,
            'assigned_date' => '2026-12-02',
        ])->assertRedirect();

        $this->assertSame('2026-12-02', $task->fresh()->scheduled_date?->toDateString());
        $this->assertSame(1, Task::query()->where('user_id', $user->id)->count());

        // Cố tình gán ngày ngoài tuần -> lỗi 302 validation
        $this->actingAs($user)->patch(route('weekly-plan.tasks.assign-date', [$weekPlan, $task]), [
            'assigned_date' => '2026-12-10',
        ])->assertSessionHasErrors('assigned_date');

        // Task xuất hiện ở cả weekly_plan_tasks và 2 daily_plan_tasks khác nhau -> chỉ đếm 1 lần
        $dailyService = app(DailyPlanService::class);
        $d1 = $dailyService->getOrCreateDraft($user, '2026-12-01');
        $d2 = $dailyService->getOrCreateDraft($user, '2026-12-02');
        $dailyService->addExistingTask($user, $d1, $task);
        $dailyService->addExistingTask($user, $d2, $task);

        $weeklyService = app(WeeklyPlanService::class);
        $stats = $weeklyService->computeStats($user, $weeklyService->normalizeWeekStart('2026-11-30'), $weekPlan);
        $this->assertSame(1, $stats['unique_total']);
    }

    public function test_cross_month_and_cross_year_week_counts_tasks_accurately_in_each_month(): void
    {
        $user = User::factory()->create();
        $weeklyService = app(WeeklyPlanService::class);
        $monthlyService = app(MonthlyPlanService::class);

        // Tuần giao năm 2026-12-28 (T2) -> 2027-01-03 (CN)
        $crossWeek = $weeklyService->getOrCreateDraft($user, '2026-12-30');
        $this->assertSame('2026-12-28', $crossWeek->week_start_date->toDateString());
        $this->assertSame('2027-01-03', $crossWeek->week_end_date->toDateString());

        $decTask = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Completed]);
        $janTask = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Pending]);

        $weeklyService->addExistingTask($user, $crossWeek, $decTask, '2026-12-31');
        $weeklyService->addExistingTask($user, $crossWeek, $janTask, '2027-01-02');

        $decStats = $monthlyService->computeStats($user, 2026, 12);
        $janStats = $monthlyService->computeStats($user, 2027, 1);

        $this->assertSame(1, $decStats['unique_total']);
        $this->assertSame(100.0, $decStats['completion_rate']);

        $this->assertSame(1, $janStats['unique_total']);
        $this->assertSame(0.0, $janStats['completion_rate']);

        $this->actingAs($user)
            ->get(route('monthly-plan.index', ['year' => 2027, 'month' => 1]))
            ->assertOk()
            ->assertSee('Tháng 01/2027');
    }

    public function test_weekly_and_monthly_plan_ownership_and_closing(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post(route('monthly-plan.confirm'), ['year' => 2026, 'month' => 12])->assertRedirect();
        $monthPlan = MonthlyPlan::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame(PlanStatus::Confirmed, $monthPlan->status);

        $this->actingAs($owner)->post(route('monthly-plan.close', $monthPlan), [
            'closing_summary' => 'Tổng kết tháng 12',
        ])->assertRedirect();
        $this->assertSame(PlanStatus::Closed, $monthPlan->fresh()->status);

        $this->actingAs($other)->put(route('monthly-plan.update', $monthPlan), ['main_goal' => 'Hack'])->assertForbidden();
    }
}
