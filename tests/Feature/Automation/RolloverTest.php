<?php

declare(strict_types=1);

namespace Tests\Feature\Automation;

use App\Enums\PlanStatus;
use App\Enums\TaskStatus;
use App\Models\DailyPlan;
use App\Models\Task;
use App\Models\TaskRollover;
use App\Models\User;
use App\Services\DailyPlanService;
use App\Services\RolloverService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolloverTest extends TestCase
{
    use RefreshDatabase;

    public function test_rollover_moves_only_eligible_tasks_preserves_data_and_protects_old_day_history(): void
    {
        $user = User::factory()->create();
        $dailyService = app(DailyPlanService::class);
        $planDay1 = $dailyService->getOrCreateDraft($user, '2026-12-01');

        $t1 = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Completed, 'completed_at' => now()]);
        $t2 = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Completed, 'completed_at' => now()]);
        $t3 = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Completed, 'completed_at' => now()]);
        $t4 = Task::factory()->create([
            'user_id' => $user->id,
            'status' => TaskStatus::Pending,
            'deadline' => '2026-12-10 17:00:00',
            'actual_minutes' => 25,
        ]);
        $t4->checklists()->create(['content' => 'Đã xong 1 phần', 'is_completed' => true]);
        $t4->checklists()->create(['content' => 'Chưa xong', 'is_completed' => false]);

        $t5 = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::InProgress]);

        foreach ([$t1, $t2, $t3, $t4, $t5] as $task) {
            $dailyService->addExistingTask($user, $planDay1, $task);
        }
        $dailyService->confirm($user, $planDay1);

        // Chạy rollover lúc 00:00 ngày 02/12
        $this->artisan('workapp:rollover-tasks', ['--date' => '2026-12-02'])->assertExitCode(0);

        // Chỉ t4 và t5 được chuyển, giữ nguyên ID, deadline, original_scheduled_date, checklist, actual_minutes
        $this->assertSame('2026-12-02', $t4->fresh()->scheduled_date?->toDateString());
        $this->assertSame('2026-12-01', $t4->fresh()->original_scheduled_date?->toDateString());
        $this->assertSame('2026-12-10 17:00:00', $t4->fresh()->deadline?->format('Y-m-d H:i:s'));
        $this->assertSame(25, $t4->fresh()->actual_minutes);
        $this->assertSame(1, $t4->fresh()->rollover_count);
        $this->assertTrue($t4->checklists()->where('is_completed', true)->exists());

        $this->assertSame('2026-12-02', $t5->fresh()->scheduled_date?->toDateString());
        $this->assertSame('2026-12-01', $t1->fresh()->scheduled_date?->toDateString());

        // Kế hoạch ngày 02/12 vẫn ở trạng thái draft (chưa xác nhận)
        $planDay2 = DailyPlan::query()->where('user_id', $user->id)->whereDate('planned_date', '2026-12-02')->firstOrFail();
        $this->assertSame(PlanStatus::Draft, $planDay2->status);

        // Hoàn thành t4 vào ngày 02/12 -> KHÔNG được làm sai tỷ lệ ngày 01/12 (3/5 = 60%)
        $t4->update(['status' => TaskStatus::Completed, 'completed_at' => now()]);
        $statsDay1 = $dailyService->computeStats($planDay1->fresh());
        $this->assertSame(3, $statsDay1['completed_count']);
        $this->assertSame(2, $statsDay1['rolled_over_count']);
        $this->assertSame(60.0, $statsDay1['completion_rate']);
    }

    public function test_rollover_ignores_ineligible_tasks_and_is_idempotent_across_reruns(): void
    {
        $user = User::factory()->create();

        $onHold = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::OnHold, 'scheduled_date' => '2026-12-01']);
        $cancelled = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Cancelled, 'scheduled_date' => '2026-12-01']);
        $disabledAuto = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Pending, 'scheduled_date' => '2026-12-01', 'auto_rollover' => false]);
        $archived = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Pending, 'scheduled_date' => '2026-12-01', 'archived_at' => now()]);
        $inbox = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Pending, 'scheduled_date' => null]);
        $deleted = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Pending, 'scheduled_date' => '2026-12-01']);
        $deleted->delete();

        $eligible = Task::factory()->create(['user_id' => $user->id, 'status' => TaskStatus::Pending, 'scheduled_date' => '2026-12-01', 'original_scheduled_date' => '2026-12-01']);

        // Chạy 2 lần liên tiếp cùng ngày
        $this->artisan('workapp:rollover-tasks', ['--date' => '2026-12-02'])->assertExitCode(0);
        $this->artisan('workapp:rollover-tasks', ['--date' => '2026-12-02'])->assertExitCode(0);

        $this->assertSame('2026-12-02', $eligible->fresh()->scheduled_date?->toDateString());
        $this->assertSame(1, $eligible->fresh()->rollover_count);
        $this->assertDatabaseCount('task_rollovers', 1);

        $this->assertSame('2026-12-01', $onHold->fresh()->scheduled_date?->toDateString());
        $this->assertSame('2026-12-01', $cancelled->fresh()->scheduled_date?->toDateString());
        $this->assertSame('2026-12-01', $disabledAuto->fresh()->scheduled_date?->toDateString());
        $this->assertSame('2026-12-01', $archived->fresh()->scheduled_date?->toDateString());
        $this->assertNull($inbox->fresh()->scheduled_date);
    }

    public function test_rollover_handles_month_end_year_end_leap_year_and_working_days_only(): void
    {
        $user = User::factory()->create();

        // Cuối tháng & cuối năm & năm nhuận
        $tYearEnd = Task::factory()->create(['user_id' => $user->id, 'scheduled_date' => '2026-12-31', 'original_scheduled_date' => '2026-12-31']);
        $this->artisan('workapp:rollover-tasks', ['--date' => '2027-01-01'])->assertExitCode(0);
        $this->assertSame('2027-01-01', $tYearEnd->fresh()->scheduled_date?->toDateString());

        $tLeap = Task::factory()->create(['user_id' => $user->id, 'scheduled_date' => '2028-02-28', 'original_scheduled_date' => '2028-02-28']);
        $this->artisan('workapp:rollover-tasks', ['--date' => '2028-02-29'])->assertExitCode(0);
        $this->assertSame('2028-02-29', $tLeap->fresh()->scheduled_date?->toDateString());

        // Chế độ chỉ chuyển sang ngày làm việc (bỏ cuối tuần)
        $user->getOrCreateSetting()->update(['rollover_on_weekends' => false, 'working_days' => [1, 2, 3, 4, 5]]);
        // 2026-12-04 là Thứ 6 -> rollover ngày Thứ 7 (2026-12-05) phải chuyển thẳng sang Thứ 2 (2026-12-07)
        $fridayTask = Task::factory()->create(['user_id' => $user->id, 'scheduled_date' => '2026-12-04', 'original_scheduled_date' => '2026-12-04']);
        $this->artisan('workapp:rollover-tasks', ['--date' => '2026-12-05'])->assertExitCode(0);
        $this->assertSame('2026-12-07', $fridayTask->fresh()->scheduled_date?->toDateString());
    }

    public function test_reconcile_recovers_multi_day_downtime_without_creating_fake_history_and_undo_works(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'scheduled_date' => '2026-11-25',
            'original_scheduled_date' => '2026-11-25',
            'status' => TaskStatus::Pending,
        ]);

        // Giả lập downtime từ 25/11 đến 01/12 (bỏ lỡ 6 ngày)
        $rolloverService = app(RolloverService::class);
        $res = $rolloverService->reconcile(CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Ho_Chi_Minh'));

        $this->assertSame(1, $res['rollover_processed']);
        $this->assertSame('2026-12-01', $task->fresh()->scheduled_date?->toDateString());
        $this->assertSame(1, $task->fresh()->rollover_count);
        $this->assertDatabaseCount('task_rollovers', 1);

        // Hoàn tác lần chuyển ngày qua controller
        $rollover = TaskRollover::query()->where('task_id', $task->id)->firstOrFail();
        $this->actingAs($user)->delete(route('rollover.undo', $rollover))->assertRedirect();

        $this->assertSame('2026-11-25', $task->fresh()->scheduled_date?->toDateString());
        $this->assertSame(0, $task->fresh()->rollover_count);
        $this->assertDatabaseCount('task_rollovers', 0);
    }

    public function test_rollover_single_task_skips_if_task_completed_just_before_transaction(): void
    {
        $user = User::factory()->create();
        $task = Task::factory()->create([
            'user_id' => $user->id,
            'scheduled_date' => '2026-12-01',
            'status' => TaskStatus::Pending,
        ]);

        // Giả lập user vừa hoàn thành trước khi rollover lock chạy
        $staleRef = Task::query()->findOrFail($task->id);
        $task->update(['status' => TaskStatus::Completed, 'completed_at' => now()]);

        $moved = app(RolloverService::class)->rolloverSingleTask($staleRef, '2026-12-02', 'auto', 'system');
        $this->assertFalse($moved);
        $this->assertSame('2026-12-01', $task->fresh()->scheduled_date?->toDateString());
    }
}
