<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlanStatus;
use App\Enums\TaskStatus;
use App\Models\DailyPlanTask;
use App\Models\MonthlyPlan;
use App\Models\MonthlyPlanTask;
use App\Models\Task;
use App\Models\User;
use App\Models\WeeklyPlanTask;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MonthlyPlanService
{
    public function __construct(
        private readonly TaskService $taskService,
    ) {}

    public function findByYearMonth(User $user, int $year, int $month): ?MonthlyPlan
    {
        return MonthlyPlan::query()
            ->where('user_id', $user->id)
            ->where('year', $year)
            ->where('month', $month)
            ->with([
                'items.task' => fn ($q) => $q->withTrashed()->with(['project:id,name,color', 'tags:id,name,color']),
            ])
            ->first();
    }

    public function getOrCreateDraft(User $user, int $year, int $month): MonthlyPlan
    {
        return DB::transaction(function () use ($user, $year, $month): MonthlyPlan {
            $plan = MonthlyPlan::query()
                ->where('user_id', $user->id)
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if ($plan !== null) {
                return $plan;
            }

            return MonthlyPlan::query()->create([
                'user_id' => $user->id,
                'year' => $year,
                'month' => $month,
                'status' => PlanStatus::Draft->value,
            ]);
        });
    }

    public function addExistingTask(
        User $user,
        MonthlyPlan $plan,
        Task $task,
        ?int $targetWeekNumber = null,
    ): MonthlyPlanTask {
        if ($task->user_id !== $user->id) {
            throw ValidationException::withMessages([
                'task_id' => 'Công việc được chọn không hợp lệ.',
            ]);
        }

        return MonthlyPlanTask::query()->firstOrCreate(
            [
                'monthly_plan_id' => $plan->id,
                'task_id' => $task->id,
            ],
            [
                'target_week_number' => $targetWeekNumber,
                'sort_order' => ((int) ($plan->items()->max('sort_order') ?? -1)) + 1,
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $taskData
     */
    public function createNewTaskInMonth(
        User $user,
        MonthlyPlan $plan,
        array $taskData,
        ?int $targetWeekNumber = null,
    ): MonthlyPlanTask {
        return DB::transaction(function () use ($user, $plan, $taskData, $targetWeekNumber): MonthlyPlanTask {
            $task = $this->taskService->create($user, $taskData);

            return $this->addExistingTask($user, $plan, $task, $targetWeekNumber);
        });
    }

    public function removeTask(MonthlyPlan $plan, Task $task): void
    {
        MonthlyPlanTask::query()
            ->where('monthly_plan_id', $plan->id)
            ->where('task_id', $task->id)
            ->delete();
    }

    /**
     * Thống kê theo khoảng ngày thực tế của tháng và COUNT(DISTINCT task_id),
     * đảm bảo không đếm trùng khi tuần giao giữa 2 tháng hoặc 2 năm.
     *
     * @return array<string, mixed>
     */
    public function computeStats(User $user, int $year, int $month, ?MonthlyPlan $plan = null): array
    {
        $start = CarbonImmutable::create($year, $month, 1)->startOfMonth();
        $end = $start->endOfMonth();
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $idsFromMonthlyPlan = $plan !== null
            ? $plan->items()->pluck('task_id')->all()
            : [];

        $schedQuery = Task::query()
            ->where('user_id', $user->id)
            ->notArchived();
        DateTimeHelper::whereDateBetween($schedQuery, 'scheduled_date', $startStr, $endStr);
        $idsFromScheduled = $schedQuery->pluck('id')->all();

        $idsFromDailyPlans = DailyPlanTask::query()
            ->whereHas('dailyPlan', function ($q) use ($user, $startStr, $endStr): void {
                $q->where('user_id', $user->id);
                DateTimeHelper::whereDateBetween($q, 'planned_date', $startStr, $endStr);
            })
            ->pluck('task_id')
            ->all();

        // Với tuần giao 2 tháng, chỉ tính những task có assigned_date nằm trong tháng này.
        $weeklyAssignedQuery = WeeklyPlanTask::query()
            ->whereHas('weeklyPlan', fn ($q) => $q->where('user_id', $user->id));
        DateTimeHelper::whereDateBetween($weeklyAssignedQuery, 'assigned_date', $startStr, $endStr);
        $idsFromWeeklyAssigned = $weeklyAssignedQuery->pluck('task_id')->all();

        $uniqueIds = array_values(array_unique(array_merge(
            $idsFromMonthlyPlan,
            $idsFromScheduled,
            $idsFromDailyPlans,
            $idsFromWeeklyAssigned,
        )));

        $tasks = $uniqueIds === []
            ? collect()
            : Task::query()
                ->where('user_id', $user->id)
                ->whereIn('id', $uniqueIds)
                ->get(['id', 'status']);

        $completed = $tasks->where('status', TaskStatus::Completed)->count();
        $cancelled = $tasks->where('status', TaskStatus::Cancelled)->count();
        $incomplete = $tasks->whereIn('status', [
            TaskStatus::Pending,
            TaskStatus::InProgress,
            TaskStatus::OnHold,
        ])->count();
        $validTotal = $completed + $incomplete;

        return [
            'unique_total' => $tasks->count(),
            'valid_total' => $validTotal,
            'completed_count' => $completed,
            'incomplete_count' => $incomplete,
            'cancelled_count' => $cancelled,
            'completion_rate' => $validTotal > 0 ? round(($completed / $validTotal) * 100, 1) : null,
        ];
    }
}
