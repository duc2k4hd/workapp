<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DailyPlanTaskSource;
use App\Enums\PlanStatus;
use App\Enums\TaskStatus;
use App\Models\DailyPlan;
use App\Models\DailyPlanTask;
use App\Models\Task;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyPlanService
{
    public const MAX_TOP_PRIORITIES = 3;

    public function __construct(
        private readonly TaskService $taskService,
        private readonly ActivityLogService $activityLog,
    ) {}

    public function findByDate(User $user, string $date): ?DailyPlan
    {
        $query = DailyPlan::query()->where('user_id', $user->id);
        DateTimeHelper::whereDateEquals($query, 'planned_date', $date);

        return $query
            ->with([
                'items.task' => fn ($q) => $q->withTrashed()->with(['project:id,name,color', 'tags:id,name,color'])->withCount([
                    'checklists',
                    'checklists as completed_checklists_count' => fn ($cq) => $cq->where('is_completed', true),
                ]),
            ])
            ->first();
    }

    public function getOrCreateDraft(User $user, string $date): DailyPlan
    {
        return DB::transaction(function () use ($user, $date): DailyPlan {
            $planQuery = DailyPlan::query()->where('user_id', $user->id);
            DateTimeHelper::whereDateEquals($planQuery, 'planned_date', $date);
            $plan = $planQuery->lockForUpdate()->first();

            if ($plan !== null) {
                return $plan;
            }

            return DailyPlan::query()->create([
                'user_id' => $user->id,
                'planned_date' => $date,
                'status' => PlanStatus::Draft->value,
            ]);
        });
    }

    /**
     * Đưa một công việc có sẵn vào kế hoạch ngày, giữ nguyên cùng task_id.
     */
    public function addExistingTask(
        User $user,
        DailyPlan $plan,
        Task $task,
        DailyPlanTaskSource $source = DailyPlanTaskSource::Manual,
        bool $isTopPriority = false,
    ): DailyPlanTask {
        if ($task->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'task_id' => 'Công việc được chọn không hợp lệ.',
            ]);
        }

        return DB::transaction(function () use ($user, $plan, $task, $source, $isTopPriority): DailyPlanTask {
            /** @var DailyPlan $lockedPlan */
            $lockedPlan = DailyPlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            $existing = DailyPlanTask::query()
                ->where('daily_plan_id', $lockedPlan->id)
                ->where('task_id', $task->id)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            if ($isTopPriority) {
                $this->ensureTopPriorityLimit($lockedPlan);
            }

            $planDate = $lockedPlan->planned_date->toDateString();
            if ($task->scheduled_date?->toDateString() !== $planDate) {
                $this->taskService->reschedule($user, $task, $planDate);
            }

            $maxSort = (int) ($lockedPlan->items()->max('sort_order') ?? -1);

            return DailyPlanTask::query()->create([
                'daily_plan_id' => $lockedPlan->id,
                'task_id' => $task->id,
                'source' => $source->value,
                'is_top_priority' => $isTopPriority,
                'is_unplanned' => $lockedPlan->isConfirmed(),
                'sort_order' => $maxSort + 1,
            ]);
        });
    }

    /**
     * Tạo công việc mới và gắn trực tiếp vào kế hoạch ngày.
     *
     * @param  array<string, mixed>  $taskData
     */
    public function createNewTaskInPlan(
        User $user,
        DailyPlan $plan,
        array $taskData,
        bool $isTopPriority = false,
    ): DailyPlanTask {
        return DB::transaction(function () use ($user, $plan, $taskData, $isTopPriority): DailyPlanTask {
            $taskData['scheduled_date'] = $plan->planned_date->toDateString();
            $task = $this->taskService->create($user, $taskData);

            return $this->addExistingTask($user, $plan, $task, DailyPlanTaskSource::Manual, $isTopPriority);
        });
    }

    public function removeTaskFromPlan(DailyPlan $plan, Task $task): void
    {
        if ($plan->isClosed()) {
            throw ValidationException::withMessages([
                'plan' => 'Kế hoạch đã tổng kết, không thể gỡ trực tiếp công việc khỏi lịch sử.',
            ]);
        }

        DailyPlanTask::query()
            ->where('daily_plan_id', $plan->id)
            ->where('task_id', $task->id)
            ->delete();
    }

    public function toggleTopPriority(DailyPlan $plan, Task $task): DailyPlanTask
    {
        return DB::transaction(function () use ($plan, $task): DailyPlanTask {
            /** @var DailyPlan $lockedPlan */
            $lockedPlan = DailyPlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            $item = DailyPlanTask::query()
                ->where('daily_plan_id', $lockedPlan->id)
                ->where('task_id', $task->id)
                ->firstOrFail();

            $nextState = ! $item->is_top_priority;
            if ($nextState) {
                $this->ensureTopPriorityLimit($lockedPlan);
            }

            $item->update(['is_top_priority' => $nextState]);

            return $item->fresh();
        });
    }

    public function confirm(User $user, DailyPlan $plan, ?string $mainGoal = null, ?string $note = null): DailyPlan
    {
        return DB::transaction(function () use ($user, $plan, $mainGoal, $note): DailyPlan {
            /** @var DailyPlan $locked */
            $locked = DailyPlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            if ($locked->isClosed()) {
                throw ValidationException::withMessages([
                    'status' => 'Kế hoạch đã tổng kết không thể chuyển ngược về trạng thái xác nhận.',
                ]);
            }

            $locked->update([
                'status' => PlanStatus::Confirmed->value,
                'confirmed_at' => $locked->confirmed_at ?? now(),
                'main_goal' => $mainGoal !== null ? trim($mainGoal) : $locked->main_goal,
                'note' => $note ?? $locked->note,
            ]);

            $this->activityLog->record($user->id, $locked, 'daily_plan.confirmed', null, [
                'planned_date' => $locked->planned_date->toDateString(),
            ]);

            return $locked->fresh();
        });
    }

    public function markRestDay(User $user, DailyPlan $plan, ?string $note = null): DailyPlan
    {
        return DB::transaction(function () use ($user, $plan, $note): DailyPlan {
            /** @var DailyPlan $locked */
            $locked = DailyPlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            if ($locked->isClosed()) {
                throw ValidationException::withMessages([
                    'status' => 'Kế hoạch đã tổng kết không thể chuyển thành ngày nghỉ.',
                ]);
            }

            $locked->update([
                'status' => PlanStatus::RestDay->value,
                'note' => $note ?? $locked->note,
            ]);

            $this->activityLog->record($user->id, $locked, 'daily_plan.marked_rest_day', null, [
                'planned_date' => $locked->planned_date->toDateString(),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * Tổng kết cuối ngày và đóng băng snapshot trạng thái công việc tại thời điểm kết thúc ngày.
     */
    public function close(
        User $user,
        DailyPlan $plan,
        ?string $closingSummary = null,
        ?int $selfRating = null,
    ): DailyPlan {
        return DB::transaction(function () use ($user, $plan, $closingSummary, $selfRating): DailyPlan {
            /** @var DailyPlan $locked */
            $locked = DailyPlan::query()
                ->whereKey($plan->id)
                ->lockForUpdate()
                ->with('items.task')
                ->firstOrFail();

            foreach ($locked->items as $item) {
                if ($item->end_of_day_status !== null) {
                    continue;
                }

                $task = $item->task;
                if ($task === null) {
                    continue;
                }

                $item->update([
                    'end_of_day_status' => $task->status->value,
                    'completed_at_in_plan' => $task->status === TaskStatus::Completed
                        ? ($task->completed_at ?? now())
                        : null,
                ]);
            }

            $locked->update([
                'status' => PlanStatus::Closed->value,
                'closed_at' => $locked->closed_at ?? now(),
                'closing_summary' => $closingSummary ?? $locked->closing_summary,
                'self_rating' => $selfRating ?? $locked->self_rating,
            ]);

            $this->activityLog->record($user->id, $locked, 'daily_plan.closed', null, [
                'planned_date' => $locked->planned_date->toDateString(),
                'self_rating' => $locked->self_rating,
            ]);

            return $locked->fresh('items.task');
        });
    }

    /**
     * Cập nhật mục tiêu/ghi chú kế hoạch. Nếu đã closed thì bắt buộc ghi log chỉnh sửa.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateMetadata(User $user, DailyPlan $plan, array $data): DailyPlan
    {
        return DB::transaction(function () use ($user, $plan, $data): DailyPlan {
            /** @var DailyPlan $locked */
            $locked = DailyPlan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();

            $old = [
                'main_goal' => $locked->main_goal,
                'note' => $locked->note,
                'closing_summary' => $locked->closing_summary,
                'self_rating' => $locked->self_rating,
            ];

            $updates = [];
            foreach (['main_goal', 'note', 'closing_summary', 'self_rating'] as $field) {
                if (array_key_exists($field, $data)) {
                    $updates[$field] = $data[$field];
                }
            }

            if ($updates !== []) {
                $locked->update($updates);
            }

            if ($locked->isClosed() && $updates !== []) {
                $this->activityLog->record($user->id, $locked, 'daily_plan.closed_edited', $old, [
                    'main_goal' => $locked->main_goal,
                    'note' => $locked->note,
                    'closing_summary' => $locked->closing_summary,
                    'self_rating' => $locked->self_rating,
                ]);
            }

            return $locked->fresh();
        });
    }

    /**
     * Sao chép có chủ đích các công việc được chọn từ một kế hoạch cũ sang ngày đích (ở trạng thái nháp).
     *
     * @param  list<int>  $taskIds
     */
    public function copySelectedTasksToDate(User $user, DailyPlan $sourcePlan, string $targetDate, array $taskIds): DailyPlan
    {
        return DB::transaction(function () use ($user, $sourcePlan, $targetDate, $taskIds): DailyPlan {
            $targetPlan = $this->getOrCreateDraft($user, $targetDate);

            $tasks = Task::query()
                ->where('user_id', $user->id)
                ->whereIn('id', $taskIds)
                ->whereIn('id', $sourcePlan->items()->pluck('task_id'))
                ->get();

            foreach ($tasks as $task) {
                $this->addExistingTask($user, $targetPlan, $task, DailyPlanTaskSource::Manual, false);
            }

            return $targetPlan->fresh('items.task');
        });
    }

    /**
     * Thống kê kế hoạch ngày theo công thức chuẩn (loại cancelled khỏi mẫu số tỷ lệ hoàn thành).
     *
     * @return array<string, int|float|null>
     */
    public function computeStats(?DailyPlan $plan): array
    {
        if ($plan === null) {
            return [
                'planned_count' => 0,
                'unplanned_count' => 0,
                'total_count' => 0,
                'valid_total' => 0,
                'completed_count' => 0,
                'incomplete_count' => 0,
                'cancelled_count' => 0,
                'rolled_over_count' => 0,
                'estimated_minutes_total' => 0,
                'actual_minutes_total' => 0,
                'completion_rate' => null,
            ];
        }

        $plan->loadMissing('items.task');

        $planned = 0;
        $unplanned = 0;
        $completed = 0;
        $incomplete = 0;
        $cancelled = 0;
        $rolledOver = 0;
        $estimatedMinutes = 0;
        $actualMinutes = 0;

        foreach ($plan->items as $item) {
            if ($item->is_unplanned) {
                $unplanned++;
            } else {
                $planned++;
            }

            if ($item->rolled_over_to_date !== null) {
                $rolledOver++;
            }

            $effectiveStatus = $item->effectiveStatusValue();
            if ($effectiveStatus === TaskStatus::Cancelled->value) {
                $cancelled++;
            } elseif ($effectiveStatus === TaskStatus::Completed->value) {
                $completed++;
            } else {
                $incomplete++;
            }

            if ($item->task !== null) {
                $estimatedMinutes += (int) ($item->task->estimated_minutes ?? 0);
                $actualMinutes += (int) ($item->task->actual_minutes ?? 0);
            }
        }

        $validTotal = $completed + $incomplete;
        $completionRate = $validTotal > 0 ? round(($completed / $validTotal) * 100, 1) : null;

        return [
            'planned_count' => $planned,
            'unplanned_count' => $unplanned,
            'total_count' => $plan->items->count(),
            'valid_total' => $validTotal,
            'completed_count' => $completed,
            'incomplete_count' => $incomplete,
            'cancelled_count' => $cancelled,
            'rolled_over_count' => $rolledOver,
            'estimated_minutes_total' => $estimatedMinutes,
            'actual_minutes_total' => $actualMinutes,
            'completion_rate' => $completionRate,
        ];
    }

    private function ensureTopPriorityLimit(DailyPlan $plan): void
    {
        $topCount = $plan->items()->where('is_top_priority', true)->count();
        if ($topCount >= self::MAX_TOP_PRIORITIES) {
            throw ValidationException::withMessages([
                'is_top_priority' => 'Mỗi ngày chỉ được chọn tối đa '.self::MAX_TOP_PRIORITIES.' công việc ưu tiên hàng đầu.',
            ]);
        }
    }
}
