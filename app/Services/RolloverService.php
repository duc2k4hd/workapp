<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DailyPlanTaskSource;
use App\Enums\PlanStatus;
use App\Enums\TaskStatus;
use App\Models\DailyPlan;
use App\Models\DailyPlanTask;
use App\Models\Task;
use App\Models\TaskRollover;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RolloverService
{
    public function __construct(
        private readonly ActivityLogService $activityLog,
        private readonly RecurrenceService $recurrenceService,
    ) {}

    /**
     * Chuyển toàn bộ công việc chưa hoàn thành của mọi người dùng sang ngày hiện tại.
     *
     * @return array{processed: int, skipped: int, failed: int}
     */
    public function rolloverAllUsers(CarbonImmutable $todayApp, string $triggerType = 'auto', bool $dryRun = false): array
    {
        $processed = 0;
        $skipped = 0;
        $failed = 0;

        User::query()->orderBy('id')->chunkById(50, function ($users) use ($todayApp, $triggerType, $dryRun, &$processed, &$skipped, &$failed): void {
            foreach ($users as $user) {
                $res = $this->rolloverForUser($user, $todayApp, $triggerType, $dryRun);
                $processed += $res['processed'];
                $skipped += $res['skipped'];
                $failed += $res['failed'];
            }
        });

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'failed' => $failed,
        ];
    }

    /**
     * @return array{processed: int, skipped: int, failed: int, target_date: string}
     */
    public function rolloverForUser(
        User $user,
        CarbonImmutable $todayApp,
        string $triggerType = 'auto',
        bool $dryRun = false,
    ): array {
        $setting = $user->getOrCreateSetting();

        if ($triggerType === 'auto' && ! $setting->auto_rollover_enabled) {
            return ['processed' => 0, 'skipped' => 0, 'failed' => 0, 'target_date' => $todayApp->toDateString()];
        }

        $targetDate = $this->resolveTargetDate($user, $todayApp);
        $processed = 0;
        $skipped = 0;
        $failed = 0;

        Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->where('auto_rollover', true)
            ->whereNotNull('scheduled_date')
            ->whereDate('scheduled_date', '<', $targetDate)
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
            ->orderBy('id')
            ->chunkById(100, function ($tasks) use ($targetDate, $triggerType, $dryRun, &$processed, &$skipped, &$failed): void {
                foreach ($tasks as $task) {
                    try {
                        $moved = $this->rolloverSingleTask($task, $targetDate, $triggerType, 'system', null, $dryRun);
                        if ($moved) {
                            $processed++;
                        } else {
                            $skipped++;
                        }
                    } catch (\Throwable) {
                        $failed++;
                    }
                }
            });

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'failed' => $failed,
            'target_date' => $targetDate,
        ];
    }

    /**
     * Chuyển tiếp một công việc cụ thể (dùng cho cả auto, reconcile và manual).
     */
    public function rolloverSingleTask(
        Task $task,
        string $targetDate,
        string $triggerType = 'manual',
        string $actorType = 'user',
        ?string $reason = null,
        bool $dryRun = false,
    ): bool {
        if ($dryRun) {
            return ! $task->trashed()
                && $task->archived_at === null
                && $task->status->isRolloverEligible()
                && $task->scheduled_date !== null
                && $task->scheduled_date->toDateString() < $targetDate
                && ($triggerType === 'manual' || $task->auto_rollover);
        }

        return DB::transaction(function () use ($task, $targetDate, $triggerType, $actorType, $reason): bool {
            /** @var Task|null $locked */
            $locked = Task::withTrashed()->whereKey($task->id)->lockForUpdate()->first();

            if (
                $locked === null
                || $locked->trashed()
                || $locked->archived_at !== null
                || ! $locked->status->isRolloverEligible()
                || $locked->scheduled_date === null
            ) {
                return false;
            }

            if ($triggerType !== 'manual' && ! $locked->auto_rollover) {
                return false;
            }

            $fromDate = $locked->scheduled_date->toDateString();
            if ($triggerType !== 'manual' && $fromDate >= $targetDate) {
                return false;
            }
            if ($triggerType === 'manual' && $fromDate === $targetDate) {
                return false;
            }

            $alreadyRolled = TaskRollover::query()
                ->where('task_id', $locked->id)
                ->whereDate('from_date', $fromDate)
                ->whereDate('to_date', $targetDate)
                ->exists();

            if ($alreadyRolled) {
                return false;
            }

            // 1. Bảo toàn snapshot lịch sử ở ngày cũ nếu ngày cũ có DailyPlan.
            $oldPlan = DailyPlan::query()
                ->where('user_id', $locked->user_id)
                ->whereDate('planned_date', $fromDate)
                ->first();

            if ($oldPlan !== null) {
                $oldItem = DailyPlanTask::query()
                    ->where('daily_plan_id', $oldPlan->id)
                    ->where('task_id', $locked->id)
                    ->first();

                if ($oldItem !== null) {
                    $oldItem->update([
                        'end_of_day_status' => $oldItem->end_of_day_status ?? $locked->status->value,
                        'rolled_over_to_date' => $targetDate,
                    ]);
                }
            }

            // 2. Ghi nhận bản ghi chuyển tiếp (UNIQUE task_id + from_date + to_date).
            try {
                TaskRollover::query()->create([
                    'user_id' => $locked->user_id,
                    'task_id' => $locked->id,
                    'from_date' => $fromDate,
                    'to_date' => $targetDate,
                    'trigger_type' => $triggerType,
                    'reason' => $reason,
                    'created_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                return false;
            }

            // 3. Cập nhật task (giữ nguyên task_id, original_scheduled_date, deadline, checklist, actual_minutes).
            $locked->update([
                'scheduled_date' => $targetDate,
                'rollover_count' => $locked->rollover_count + 1,
            ]);

            // 4. Đưa vào kế hoạch ngày mới ở trạng thái nháp (KHÔNG tự chuyển thành confirmed).
            $targetPlan = DailyPlan::query()
                ->where('user_id', $locked->user_id)
                ->whereDate('planned_date', $targetDate)
                ->first();

            if ($targetPlan === null) {
                $targetPlan = DailyPlan::query()->create([
                    'user_id' => $locked->user_id,
                    'planned_date' => $targetDate,
                    'status' => PlanStatus::Draft->value,
                ]);
            }

            if (! $targetPlan->isClosed()) {
                DailyPlanTask::query()->firstOrCreate(
                    [
                        'daily_plan_id' => $targetPlan->id,
                        'task_id' => $locked->id,
                    ],
                    [
                        'source' => DailyPlanTaskSource::Rollover->value,
                        'is_top_priority' => false,
                        'is_unplanned' => false,
                        'sort_order' => ((int) ($targetPlan->items()->max('sort_order') ?? -1)) + 1,
                    ]
                );
            }

            $this->activityLog->record($locked->user_id, $locked, 'task.rolled_over', [
                'scheduled_date' => $fromDate,
            ], [
                'scheduled_date' => $targetDate,
                'rollover_count' => $locked->rollover_count,
                'trigger_type' => $triggerType,
            ], $actorType);

            return true;
        });
    }

    /**
     * Chuyển toàn bộ việc chưa hoàn thành của một ngày sang ngày kế tiếp theo yêu cầu thủ công.
     */
    public function manualRolloverDay(User $user, string $fromDate, string $toDate): int
    {
        $moved = 0;

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereDate('scheduled_date', $fromDate)
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
            ->get();

        foreach ($tasks as $task) {
            if ($this->rolloverSingleTask($task, $toDate, 'manual', 'user', 'Chuyển ngày thủ công')) {
                $moved++;
            }
        }

        return $moved;
    }

    /**
     * Hoàn tác một lần chuyển tiếp khi dữ liệu chưa phát sinh xung đột.
     */
    public function undoRollover(User $user, TaskRollover $rollover): Task
    {
        if ($rollover->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'rollover' => 'Không có quyền hoàn tác lần chuyển ngày này.',
            ]);
        }

        return DB::transaction(function () use ($user, $rollover): Task {
            /** @var Task|null $task */
            $task = Task::query()->whereKey($rollover->task_id)->lockForUpdate()->first();
            if ($task === null) {
                throw ValidationException::withMessages([
                    'rollover' => 'Công việc đã bị xóa, không thể hoàn tác.',
                ]);
            }

            $hasNewerRollover = TaskRollover::query()
                ->where('task_id', $task->id)
                ->where('id', '>', $rollover->id)
                ->exists();

            if ($hasNewerRollover || $task->scheduled_date?->toDateString() !== $rollover->to_date->toDateString()) {
                throw ValidationException::withMessages([
                    'rollover' => 'Công việc đã có thay đổi ngày mới hơn, không thể hoàn tác an toàn.',
                ]);
            }

            $fromDate = $rollover->from_date->toDateString();
            $toDate = $rollover->to_date->toDateString();

            $targetPlan = DailyPlan::query()
                ->where('user_id', $user->id)
                ->whereDate('planned_date', $toDate)
                ->first();

            if ($targetPlan !== null && ! $targetPlan->isClosed()) {
                DailyPlanTask::query()
                    ->where('daily_plan_id', $targetPlan->id)
                    ->where('task_id', $task->id)
                    ->where('source', DailyPlanTaskSource::Rollover->value)
                    ->delete();
            }

            $oldPlan = DailyPlan::query()
                ->where('user_id', $user->id)
                ->whereDate('planned_date', $fromDate)
                ->first();

            if ($oldPlan !== null && ! $oldPlan->isClosed()) {
                DailyPlanTask::query()
                    ->where('daily_plan_id', $oldPlan->id)
                    ->where('task_id', $task->id)
                    ->update([
                        'rolled_over_to_date' => null,
                        'end_of_day_status' => null,
                    ]);
            }

            $task->update([
                'scheduled_date' => $fromDate,
                'rollover_count' => max(0, $task->rollover_count - 1),
            ]);

            $rollover->delete();

            $this->activityLog->record($user->id, $task, 'task.rollover_undone', [
                'scheduled_date' => $toDate,
            ], [
                'scheduled_date' => $fromDate,
            ]);

            return $task->fresh();
        });
    }

    /**
     * Phục hồi khi hệ thống ngừng hoạt động nhiều ngày hoặc bỏ sót cron lúc 00:00.
     *
     * @return array{rollover_processed: int, rollover_skipped: int, recurring_processed: int, closed_snapshots: int}
     */
    public function reconcile(CarbonImmutable $nowApp, bool $dryRun = false): array
    {
        $todayStr = $nowApp->toDateString();
        $closedSnapshots = 0;

        // 1. Đóng snapshot cho các DailyPlan các ngày trước còn thiếu snapshot (không bịa ngày trống).
        $pastPlans = DailyPlan::query()
            ->whereDate('planned_date', '<', $todayStr)
            ->whereIn('status', [PlanStatus::Draft->value, PlanStatus::Confirmed->value])
            ->with('items.task')
            ->get();

        foreach ($pastPlans as $plan) {
            foreach ($plan->items as $item) {
                if ($item->end_of_day_status === null && $item->task !== null) {
                    if (! $dryRun) {
                        $item->update([
                            'end_of_day_status' => $item->task->status->value,
                            'completed_at_in_plan' => $item->task->status === TaskStatus::Completed
                                ? ($item->task->completed_at ?? now())
                                : null,
                        ]);
                    }
                    $closedSnapshots++;
                }
            }
        }

        // 2. Chuyển thẳng các công việc tồn đọng về ngày hiện tại.
        $rolloverRes = $this->rolloverAllUsers($nowApp, 'reconcile', $dryRun);

        // 3. Đảm bảo các công việc định kỳ đến hạn hôm nay được tạo nếu cron 00:05 bị bỏ lỡ.
        $recurringRes = $this->recurrenceService->generateAllForDateRange($nowApp, $nowApp, $dryRun);

        return [
            'rollover_processed' => $rolloverRes['processed'],
            'rollover_skipped' => $rolloverRes['skipped'],
            'recurring_processed' => $recurringRes['processed'],
            'closed_snapshots' => $closedSnapshots,
        ];
    }

    private function resolveTargetDate(User $user, CarbonImmutable $todayApp): string
    {
        $setting = $user->getOrCreateSetting();

        if ($setting->rollover_on_weekends) {
            return $todayApp->toDateString();
        }

        $workingDays = $setting->effectiveWorkingDays();
        $candidate = $todayApp;

        for ($i = 0; $i < 7; $i++) {
            if (in_array($candidate->dayOfWeekIso, $workingDays, true)) {
                return $candidate->toDateString();
            }
            $candidate = $candidate->addDay();
        }

        return $todayApp->toDateString();
    }
}
