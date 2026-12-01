<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\GoalStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Goal;
use App\Models\Task;
use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardService
{
    /**
     * @var list<string>
     */
    public const DEFAULT_WIDGET_KEYS = [
        'weekly_progress',
        'monthly_progress',
        'goals',
        'time_tracking',
        'high_priority',
        'overdue',
        'repeated_delayed',
    ];

    public function __construct(
        private readonly DailyPlanService $dailyPlanService,
        private readonly WeeklyPlanService $weeklyPlanService,
        private readonly MonthlyPlanService $monthlyPlanService,
        private readonly TimeTrackingService $timeTrackingService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildSummary(User $user): array
    {
        $nowApp = DateTimeHelper::nowInApp();
        $todayDate = $nowApp->toDateString();
        $weekStart = $nowApp->startOfWeek(CarbonInterface::MONDAY);
        $year = (int) $nowApp->year;
        $month = (int) $nowApp->month;

        $todayPlan = $this->dailyPlanService->findByDate($user, $todayDate);
        $planStats = $this->dailyPlanService->computeStats($todayPlan);

        $weeklyPlan = $this->weeklyPlanService->findByDate($user, $todayDate);
        $weeklyStats = $this->weeklyPlanService->computeStats($user, $weekStart, $weeklyPlan);

        $monthlyPlan = $this->monthlyPlanService->findByYearMonth($user, $year, $month);
        $monthlyStats = $this->monthlyPlanService->computeStats($user, $year, $month, $monthlyPlan);

        $todayTasksQuery = Task::query()
            ->where('user_id', $user->id)
            ->notArchived();
        DateTimeHelper::whereDateEquals($todayTasksQuery, 'scheduled_date', $todayDate);

        $todayTasks = $todayTasksQuery
            ->with(['project:id,name,color', 'tags:id,name,color'])
            ->withCount([
                'checklists',
                'checklists as completed_checklists_count' => fn (Builder $q): Builder => $q->where('is_completed', true),
                'subtasks',
                'subtasks as completed_subtasks_count' => fn (Builder $q): Builder => $q->where('status', TaskStatus::Completed->value),
            ])
            ->orderByDesc('is_pinned')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'user_id', 'project_id', 'title', 'status', 'priority', 'scheduled_date', 'deadline', 'is_pinned', 'sort_order', 'rollover_count', 'estimated_minutes', 'actual_minutes']);

        $overdueTasks = Task::query()
            ->where('user_id', $user->id)
            ->overdue()
            ->with('project:id,name,color')
            ->orderBy('deadline')
            ->limit(8)
            ->get();

        $highPriorityTasks = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
            ->whereIn('priority', [TaskPriority::P1->value, TaskPriority::P2->value])
            ->with('project:id,name,color')
            ->orderByRaw("CASE priority WHEN 'P1' THEN 1 WHEN 'P2' THEN 2 ELSE 3 END")
            ->orderBy('deadline')
            ->limit(8)
            ->get();

        $rolledOverToday = $todayTasks->filter(fn (Task $t): bool => $t->rollover_count > 0);
        $repeatedDelayedTasks = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
            ->where('rollover_count', '>=', (int) config('workapp.notifications.repeated_rollover_threshold', 3))
            ->orderByDesc('rollover_count')
            ->limit(5)
            ->get();

        $activeGoals = Goal::query()
            ->where('user_id', $user->id)
            ->where('status', GoalStatus::Active->value)
            ->with('tasks:id,goal_id,status')
            ->orderBy('deadline')
            ->limit(4)
            ->get(['id', 'title', 'horizon', 'progress_mode', 'target_value', 'current_value', 'manual_progress', 'deadline']);

        $weekDailyTime = $this->timeTrackingService->dailyTotalsInRange(
            $user,
            $weekStart->toDateString(),
            $weekStart->addDays(6)->toDateString()
        );
        $todayWorkedSeconds = $weekDailyTime[$todayDate] ?? 0;
        $weekWorkedSeconds = array_sum($weekDailyTime);

        $inboxCount = Task::query()
            ->where('user_id', $user->id)
            ->inbox()
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->count();

        $todayStats = $this->computeTaskListStats($todayTasks);
        $visibleWidgets = $this->resolveVisibleWidgets($user);

        return [
            'todayDate' => $todayDate,
            'todayFormatted' => $nowApp->format((string) config('workapp.formats.date', 'd/m/Y')),
            'weekdayLabel' => ucfirst($nowApp->isoFormat('dddd')),
            'todayPlan' => $todayPlan,
            'planStats' => $planStats,
            'weeklyStats' => $weeklyStats,
            'monthlyStats' => $monthlyStats,
            'activeGoals' => $activeGoals,
            'todayWorkedSeconds' => $todayWorkedSeconds,
            'weekWorkedSeconds' => $weekWorkedSeconds,
            'activeTimeEntry' => $this->timeTrackingService->activeEntry($user),
            'todayTasks' => $todayTasks,
            'todayStats' => $todayStats,
            'overdueTasks' => $overdueTasks,
            'highPriorityTasks' => $highPriorityTasks,
            'rolledOverCount' => $rolledOverToday->count(),
            'repeatedDelayedTasks' => $repeatedDelayedTasks,
            'inboxCount' => $inboxCount,
            'visibleWidgets' => $visibleWidgets,
        ];
    }

    /**
     * @return array<string, bool>
     */
    public function resolveVisibleWidgets(User $user): array
    {
        $saved = $user->getOrCreateSetting()->dashboard_widgets;
        $defaults = array_fill_keys(self::DEFAULT_WIDGET_KEYS, true);

        if (! is_array($saved) || $saved === []) {
            return $defaults;
        }

        foreach (self::DEFAULT_WIDGET_KEYS as $key) {
            if (array_key_exists($key, $saved)) {
                $defaults[$key] = (bool) $saved[$key];
            }
        }

        return $defaults;
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @return array<string, int|float|null>
     */
    private function computeTaskListStats(Collection $tasks): array
    {
        $completed = $tasks->where('status', TaskStatus::Completed)->count();
        $inProgress = $tasks->where('status', TaskStatus::InProgress)->count();
        $pending = $tasks->where('status', TaskStatus::Pending)->count();
        $cancelled = $tasks->where('status', TaskStatus::Cancelled)->count();
        $incomplete = $tasks->whereIn('status', [TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::OnHold])->count();
        $validTotal = $completed + $incomplete;

        return [
            'total' => $tasks->count(),
            'completed' => $completed,
            'in_progress' => $inProgress,
            'pending' => $pending,
            'incomplete' => $incomplete,
            'cancelled' => $cancelled,
            'valid_total' => $validTotal,
            'completion_rate' => $validTotal > 0 ? round(($completed / $validTotal) * 100, 1) : null,
        ];
    }
}
