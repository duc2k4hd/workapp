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
use App\Models\WeeklyPlan;
use App\Models\WeeklyPlanTask;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WeeklyPlanService
{
    public function __construct(
        private readonly TaskService $taskService,
        private readonly DailyPlanService $dailyPlanService,
    ) {}

    public function normalizeWeekStart(string $anyDate): CarbonImmutable
    {
        return CarbonImmutable::parse($anyDate)->startOfWeek(CarbonInterface::MONDAY);
    }

    public function findByDate(User $user, string $anyDate): ?WeeklyPlan
    {
        $weekStart = $this->normalizeWeekStart($anyDate)->toDateString();

        $query = WeeklyPlan::query()->where('user_id', $user->id);
        DateTimeHelper::whereDateEquals($query, 'week_start_date', $weekStart);

        return $query
            ->with([
                'items.task' => fn ($q) => $q->withTrashed()->with(['project:id,name,color', 'tags:id,name,color']),
            ])
            ->first();
    }

    public function getOrCreateDraft(User $user, string $anyDate): WeeklyPlan
    {
        $start = $this->normalizeWeekStart($anyDate);
        $end = $start->addDays(6);

        return DB::transaction(function () use ($user, $start, $end): WeeklyPlan {
            $planQuery = WeeklyPlan::query()->where('user_id', $user->id);
            DateTimeHelper::whereDateEquals($planQuery, 'week_start_date', $start->toDateString());
            $plan = $planQuery->lockForUpdate()->first();

            if ($plan !== null) {
                return $plan;
            }

            return WeeklyPlan::query()->create([
                'user_id' => $user->id,
                'week_start_date' => $start->toDateString(),
                'week_end_date' => $end->toDateString(),
                'status' => PlanStatus::Draft->value,
            ]);
        });
    }

    public function addExistingTask(
        User $user,
        WeeklyPlan $plan,
        Task $task,
        ?string $assignedDate = null,
    ): WeeklyPlanTask {
        if ($task->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'task_id' => 'Công việc được chọn không hợp lệ.',
            ]);
        }

        $this->validateAssignedDateInWeek($plan, $assignedDate);

        return DB::transaction(function () use ($user, $plan, $task, $assignedDate): WeeklyPlanTask {
            $item = WeeklyPlanTask::query()->firstOrCreate(
                [
                    'weekly_plan_id' => $plan->id,
                    'task_id' => $task->id,
                ],
                [
                    'assigned_date' => $assignedDate,
                    'sort_order' => ((int) ($plan->items()->max('sort_order') ?? -1)) + 1,
                ]
            );

            if ($assignedDate !== null) {
                $this->syncAssignedDate($user, $plan, $task, $item, $assignedDate);
            }

            return $item->fresh('task');
        });
    }

    /**
     * @param  array<string, mixed>  $taskData
     */
    public function createNewTaskInWeek(
        User $user,
        WeeklyPlan $plan,
        array $taskData,
        ?string $assignedDate = null,
    ): WeeklyPlanTask {
        $this->validateAssignedDateInWeek($plan, $assignedDate);

        return DB::transaction(function () use ($user, $plan, $taskData, $assignedDate): WeeklyPlanTask {
            if ($assignedDate !== null) {
                $taskData['scheduled_date'] = $assignedDate;
            }
            $task = $this->taskService->create($user, $taskData);

            return $this->addExistingTask($user, $plan, $task, $assignedDate);
        });
    }

    public function assignDate(
        User $user,
        WeeklyPlan $plan,
        Task $task,
        ?string $assignedDate,
    ): WeeklyPlanTask {
        $this->validateAssignedDateInWeek($plan, $assignedDate);

        return DB::transaction(function () use ($user, $plan, $task, $assignedDate): WeeklyPlanTask {
            $item = WeeklyPlanTask::query()
                ->where('weekly_plan_id', $plan->id)
                ->where('task_id', $task->id)
                ->firstOrFail();

            $this->syncAssignedDate($user, $plan, $task, $item, $assignedDate);

            return $item->fresh('task');
        });
    }

    public function removeTask(WeeklyPlan $plan, Task $task): void
    {
        WeeklyPlanTask::query()
            ->where('weekly_plan_id', $plan->id)
            ->where('task_id', $task->id)
            ->delete();
    }

    /**
     * Thống kê tuần không đếm trùng task_id dù task xuất hiện ở nhiều ngày trong tuần.
     *
     * @return array<string, mixed>
     */
    public function computeStats(User $user, CarbonImmutable $weekStart, ?WeeklyPlan $plan = null): array
    {
        $startStr = $weekStart->toDateString();
        $endStr = $weekStart->addDays(6)->toDateString();

        $taskIdsFromWeekPlan = $plan !== null
            ? $plan->items()->pluck('task_id')->all()
            : [];

        $scheduledQuery = Task::query()
            ->where('user_id', $user->id)
            ->notArchived();
        DateTimeHelper::whereDateBetween($scheduledQuery, 'scheduled_date', $startStr, $endStr);
        $taskIdsFromScheduled = $scheduledQuery->pluck('id')->all();

        $taskIdsFromDailyPlans = DailyPlanTask::query()
            ->whereHas('dailyPlan', function ($q) use ($user, $startStr, $endStr): void {
                $q->where('user_id', $user->id);
                DateTimeHelper::whereDateBetween($q, 'planned_date', $startStr, $endStr);
            })
            ->pluck('task_id')
            ->all();

        $uniqueTaskIds = array_values(array_unique(array_merge(
            $taskIdsFromWeekPlan,
            $taskIdsFromScheduled,
            $taskIdsFromDailyPlans,
        )));

        $tasks = $uniqueTaskIds === []
            ? collect()
            : Task::query()
                ->where('user_id', $user->id)
                ->whereIn('id', $uniqueTaskIds)
                ->get(['id', 'status', 'scheduled_date']);

        $completed = $tasks->where('status', TaskStatus::Completed)->count();
        $cancelled = $tasks->where('status', TaskStatus::Cancelled)->count();
        $incomplete = $tasks->whereIn('status', [
            TaskStatus::Pending,
            TaskStatus::InProgress,
            TaskStatus::OnHold,
        ])->count();
        $validTotal = $completed + $incomplete;
        $completionRate = $validTotal > 0 ? round(($completed / $validTotal) * 100, 1) : null;

        $dailyLoads = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $weekStart->addDays($i)->toDateString();
            $dailyLoads[$day] = $tasks->filter(
                fn (Task $t): bool => $t->scheduled_date?->toDateString() === $day
            )->count();
        }

        return [
            'unique_total' => $tasks->count(),
            'valid_total' => $validTotal,
            'completed_count' => $completed,
            'incomplete_count' => $incomplete,
            'cancelled_count' => $cancelled,
            'completion_rate' => $completionRate,
            'daily_loads' => $dailyLoads,
        ];
    }

    private function validateAssignedDateInWeek(WeeklyPlan $plan, ?string $assignedDate): void
    {
        if ($assignedDate === null || $assignedDate === '') {
            return;
        }

        $start = $plan->week_start_date->toDateString();
        $end = $plan->week_end_date->toDateString();

        if ($assignedDate < $start || $assignedDate > $end) {
            throw ValidationException::withMessages([
                'assigned_date' => "Ngày phân bổ phải nằm trong tuần ({$start} đến {$end}).",
            ]);
        }
    }

    private function syncAssignedDate(
        User $user,
        WeeklyPlan $plan,
        Task $task,
        WeeklyPlanTask $item,
        ?string $newDate,
    ): void {
        $oldDate = $item->assigned_date?->toDateString();

        if ($oldDate !== null && $oldDate !== $newDate) {
            $oldPlanQuery = DailyPlan::query()->where('user_id', $user->id);
            DateTimeHelper::whereDateEquals($oldPlanQuery, 'planned_date', $oldDate);
            $oldDailyPlan = $oldPlanQuery->first();

            if ($oldDailyPlan !== null && ! $oldDailyPlan->isClosed()) {
                DailyPlanTask::query()
                    ->where('daily_plan_id', $oldDailyPlan->id)
                    ->where('task_id', $task->id)
                    ->where('source', DailyPlanTaskSource::Weekly->value)
                    ->delete();
            }
        }

        $item->update(['assigned_date' => $newDate]);
        $this->taskService->reschedule($user, $task, $newDate);

        if ($newDate !== null) {
            $newPlanQuery = DailyPlan::query()->where('user_id', $user->id);
            DateTimeHelper::whereDateEquals($newPlanQuery, 'planned_date', $newDate);
            $newDailyPlan = $newPlanQuery->first();

            if ($newDailyPlan !== null && ! $newDailyPlan->isClosed()) {
                $this->dailyPlanService->addExistingTask(
                    $user,
                    $newDailyPlan,
                    $task->fresh(),
                    DailyPlanTaskSource::Weekly,
                    false
                );
            }
        }
    }
}
