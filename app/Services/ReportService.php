<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\DailyPlan;
use App\Models\DailyPlanTask;
use App\Models\Goal;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskRollover;
use App\Models\User;
use App\Models\WeeklyPlanTask;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(
        private readonly TimeTrackingService $timeTrackingService,
    ) {}

    /**
     * Xây dựng báo cáo tổng hợp theo kỳ (day, week, month, quarter, year, custom).
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function buildReport(User $user, array $params = []): array
    {
        $period = (string) ($params['period'] ?? 'week');
        if (! in_array($period, ['day', 'week', 'month', 'quarter', 'year', 'custom'], true)) {
            $period = 'week';
        }

        $anchorStr = (string) ($params['date'] ?? DateTimeHelper::todayInApp());
        try {
            $anchor = CarbonImmutable::parse($anchorStr, DateTimeHelper::appTimezone());
        } catch (\Throwable) {
            $anchor = DateTimeHelper::nowInApp();
        }

        [$start, $end, $prevStart, $prevEnd, $periodLabel] = $this->resolvePeriodRange(
            $period,
            $anchor,
            $params['start_date'] ?? null,
            $params['end_date'] ?? null
        );

        $filters = [
            'project_id' => ! empty($params['project_id']) ? (int) $params['project_id'] : null,
            'goal_id' => ! empty($params['goal_id']) ? (int) $params['goal_id'] : null,
            'tag_id' => ! empty($params['tag_id']) ? (int) $params['tag_id'] : null,
        ];

        $current = $this->computePeriodSummary($user, $start->toDateString(), $end->toDateString(), $filters);
        $previous = $this->computePeriodSummary($user, $prevStart->toDateString(), $prevEnd->toDateString(), $filters);

        $rateDelta = ($current['unique_tasks']['completion_rate'] !== null && $previous['unique_tasks']['completion_rate'] !== null)
            ? round($current['unique_tasks']['completion_rate'] - $previous['unique_tasks']['completion_rate'], 1)
            : null;

        $completedDelta = $current['unique_tasks']['completed'] - $previous['unique_tasks']['completed'];

        $dailySeries = $this->buildSeries($user, $start, $end, $filters);

        return [
            'period' => $period,
            'period_label' => $periodLabel,
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'start_formatted' => $start->format('d/m/Y'),
            'end_formatted' => $end->format('d/m/Y'),
            'previous_start_formatted' => $prevStart->format('d/m/Y'),
            'previous_end_formatted' => $prevEnd->format('d/m/Y'),
            'filters' => $filters,
            'current' => $current,
            'previous' => $previous,
            'comparison' => [
                'completion_rate_delta' => $rateDelta,
                'completed_delta' => $completedDelta,
            ],
            'series' => $dailySeries,
            'projects' => $this->buildProjectBreakdown($user, $current['tasks']),
            'goals' => $this->buildGoalBreakdown($user, $current['tasks']),
            'delayed_tasks' => $this->buildDelayedTasksList($user, $start->toDateString(), $end->toDateString(), $filters),
        ];
    }

    /**
     * Tính toán số liệu không đếm trùng (COUNT DISTINCT task_id) cho 1 khoảng ngày.
     *
     * @param  array<string, int|null>  $filters
     * @return array<string, mixed>
     */
    public function computePeriodSummary(User $user, string $startStr, string $endStr, array $filters = []): array
    {
        $tz = DateTimeHelper::appTimezone();
        $utcStart = CarbonImmutable::parse($startStr.' 00:00:00', $tz)->setTimezone('UTC');
        $utcEnd = CarbonImmutable::parse($endStr.' 23:59:59', $tz)->setTimezone('UTC');

        $scheduledTaskIds = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->where(function (Builder $q) use ($startStr, $endStr, $utcStart, $utcEnd): void {
                $q->where(function (Builder $sq) use ($startStr, $endStr): void {
                    DateTimeHelper::whereDateBetween($sq, 'scheduled_date', $startStr, $endStr);
                })->orWhereBetween('completed_at', [$utcStart, $utcEnd]);
            })
            ->pluck('id')
            ->all();

        $dailyPlanItemsQuery = DailyPlanTask::query()
            ->whereHas('dailyPlan', function (Builder $q) use ($user, $startStr, $endStr): void {
                $q->where('user_id', $user->id);
                DateTimeHelper::whereDateBetween($q, 'planned_date', $startStr, $endStr);
            })
            ->with(['dailyPlan:id,planned_date,status', 'task:id,user_id,project_id,goal_id,status']);

        $dailyPlanItems = $dailyPlanItemsQuery->get();
        $dailyTaskIds = $dailyPlanItems->pluck('task_id')->all();

        $weeklyAssignedQuery = WeeklyPlanTask::query()
            ->whereHas('weeklyPlan', fn (Builder $q): Builder => $q->where('user_id', $user->id));
        DateTimeHelper::whereDateBetween($weeklyAssignedQuery, 'assigned_date', $startStr, $endStr);
        $weeklyAssignedIds = $weeklyAssignedQuery->pluck('task_id')->all();

        $distinctIds = array_values(array_unique(array_merge($scheduledTaskIds, $dailyTaskIds, $weeklyAssignedIds)));

        $tasksQuery = Task::query()
            ->where('user_id', $user->id)
            ->whereIn('id', $distinctIds === [] ? [0] : $distinctIds)
            ->with(['project:id,name,color', 'goal:id,title', 'tags:id,name']);

        $this->applyTaskFilters($tasksQuery, $filters);

        /** @var Collection<int, Task> $tasks */
        $tasks = $distinctIds === []
            ? collect()
            : $tasksQuery->get(['id', 'user_id', 'title', 'status', 'priority', 'project_id', 'goal_id', 'scheduled_date', 'estimated_minutes', 'actual_minutes', 'rollover_count']);
        $filteredTaskIds = $tasks->pluck('id')->all();
        $filteredIdSet = array_flip($filteredTaskIds);

        // Thống kê trên tập DISTINCT task_id
        $completed = $tasks->where('status', TaskStatus::Completed)->count();
        $cancelled = $tasks->where('status', TaskStatus::Cancelled)->count();
        $incomplete = $tasks->whereIn('status', [
            TaskStatus::Pending,
            TaskStatus::InProgress,
            TaskStatus::OnHold,
        ])->count();
        $validTotal = $completed + $incomplete;
        $completionRate = $validTotal > 0 ? round(($completed / $validTotal) * 100, 1) : null;

        // Thống kê dựa trên snapshot kế hoạch ngày (giữ chính xác lịch sử ngày đã đóng)
        $snapCompleted = 0;
        $snapIncomplete = 0;
        $snapCancelled = 0;
        $appearancesCount = 0;

        foreach ($dailyPlanItems as $item) {
            if (! isset($filteredIdSet[$item->task_id])) {
                continue;
            }
            $appearancesCount++;

            $effectiveStatus = $item->end_of_day_status
                ?? ($item->task?->status?->value ?? TaskStatus::Pending->value);

            if ($effectiveStatus === TaskStatus::Cancelled->value) {
                $snapCancelled++;
            } elseif ($effectiveStatus === TaskStatus::Completed->value) {
                $snapCompleted++;
            } else {
                $snapIncomplete++;
            }
        }

        $snapValidTotal = $snapCompleted + $snapIncomplete;
        $snapRate = $snapValidTotal > 0 ? round(($snapCompleted / $snapValidTotal) * 100, 1) : null;

        if ($filteredTaskIds === []) {
            $rolloverEventsCount = 0;
        } else {
            $rolloverQuery = TaskRollover::query()
                ->where('user_id', $user->id)
                ->whereIn('task_id', $filteredTaskIds);
            DateTimeHelper::whereDateBetween($rolloverQuery, 'to_date', $startStr, $endStr);
            $rolloverEventsCount = $rolloverQuery->count();
        }

        $dailyTimeMap = $this->timeTrackingService->dailyTotalsInRange($user, $startStr, $endStr);
        $totalWorkedSeconds = array_sum($dailyTimeMap);

        return [
            'tasks' => $tasks,
            'unique_tasks' => [
                'total' => $tasks->count(),
                'completed' => $completed,
                'incomplete' => $incomplete,
                'cancelled' => $cancelled,
                'valid_total' => $validTotal,
                'completion_rate' => $completionRate,
                'estimated_minutes_total' => (int) $tasks->sum('estimated_minutes'),
                'actual_minutes_total' => (int) $tasks->sum('actual_minutes'),
            ],
            'daily_plan_snapshot' => [
                'appearances' => $appearancesCount,
                'valid_total' => $snapValidTotal,
                'completed' => $snapCompleted,
                'incomplete' => $snapIncomplete,
                'cancelled' => $snapCancelled,
                'completion_rate' => $snapRate,
            ],
            'rollover_events' => $rolloverEventsCount,
            'total_worked_seconds' => $totalWorkedSeconds,
            'daily_time_seconds' => $dailyTimeMap,
        ];
    }

    /**
     * @param  array<string, int|null>  $filters
     * @return list<array<string, mixed>>
     */
    private function buildSeries(User $user, CarbonImmutable $start, CarbonImmutable $end, array $filters): array
    {
        $daysDiff = $start->diffInDays($end) + 1;
        $timeMap = $this->timeTrackingService->dailyTotalsInRange($user, $start->toDateString(), $end->toDateString());

        $plansQuery = DailyPlan::query()->where('user_id', $user->id);
        DateTimeHelper::whereDateBetween($plansQuery, 'planned_date', $start->toDateString(), $end->toDateString());
        $plansByDate = $plansQuery
            ->with(['items.task.tags:id'])
            ->get()
            ->keyBy(fn (DailyPlan $p): string => $p->planned_date->toDateString());

        $rolloversQuery = TaskRollover::query()->where('user_id', $user->id);
        DateTimeHelper::whereDateBetween($rolloversQuery, 'to_date', $start->toDateString(), $end->toDateString());
        $rolloversByDate = $rolloversQuery
            ->get(['id', 'to_date'])
            ->groupBy(fn (TaskRollover $r): string => $r->to_date->toDateString());

        // Nếu khoảng xem > 62 ngày (ví dụ theo Năm hoặc Quý dài), gộp theo Tháng để bảng/biểu đồ súc tích.
        if ($daysDiff > 62) {
            $buckets = [];
            $cursor = $start->startOfMonth();
            while ($cursor->lessThanOrEqualTo($end)) {
                $monthStart = $cursor->greaterThan($start) ? $cursor : $start;
                $monthEnd = $cursor->endOfMonth()->lessThan($end) ? $cursor->endOfMonth() : $end;
                $summary = $this->computePeriodSummary($user, $monthStart->toDateString(), $monthEnd->toDateString(), $filters);

                $buckets[] = [
                    'label' => 'T'.$cursor->format('m/Y'),
                    'date' => $monthStart->toDateString(),
                    'valid_total' => $summary['unique_tasks']['valid_total'],
                    'completed' => $summary['unique_tasks']['completed'],
                    'cancelled' => $summary['unique_tasks']['cancelled'],
                    'completion_rate' => $summary['unique_tasks']['completion_rate'],
                    'worked_minutes' => (int) round($summary['total_worked_seconds'] / 60),
                    'rollover_count' => $summary['rollover_events'],
                ];

                $cursor = $cursor->addMonth()->startOfMonth();
            }

            return $buckets;
        }

        $series = [];
        for ($i = 0; $i < $daysDiff; $i++) {
            $day = $start->addDays($i);
            $dayStr = $day->toDateString();
            $plan = $plansByDate->get($dayStr);

            $completed = 0;
            $incomplete = 0;
            $cancelled = 0;

            if ($plan !== null) {
                foreach ($plan->items as $item) {
                    $task = $item->task;
                    if ($task !== null && ! $this->taskMatchesFilters($task, $filters)) {
                        continue;
                    }

                    $eff = $item->end_of_day_status ?? ($task?->status?->value ?? TaskStatus::Pending->value);
                    if ($eff === TaskStatus::Cancelled->value) {
                        $cancelled++;
                    } elseif ($eff === TaskStatus::Completed->value) {
                        $completed++;
                    } else {
                        $incomplete++;
                    }
                }
            }

            $validTotal = $completed + $incomplete;
            $series[] = [
                'label' => $day->format('d/m'),
                'date' => $dayStr,
                'valid_total' => $validTotal,
                'completed' => $completed,
                'cancelled' => $cancelled,
                'completion_rate' => $validTotal > 0 ? round(($completed / $validTotal) * 100, 1) : null,
                'worked_minutes' => (int) round(($timeMap[$dayStr] ?? 0) / 60),
                'rollover_count' => $rolloversByDate->get($dayStr)?->count() ?? 0,
            ];
        }

        return $series;
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @return list<array<string, mixed>>
     */
    private function buildProjectBreakdown(User $user, Collection $tasks): array
    {
        $projects = Project::query()
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get(['id', 'name', 'color'])
            ->keyBy('id');

        return $tasks->groupBy(fn (Task $t): string => (string) ($t->project_id ?? 'inbox'))
            ->map(function (Collection $group, string $key) use ($projects): array {
                $proj = $key === 'inbox' ? null : $projects->get((int) $key);
                $completed = $group->where('status', TaskStatus::Completed)->count();
                $cancelled = $group->where('status', TaskStatus::Cancelled)->count();
                $incomplete = $group->whereIn('status', [TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::OnHold])->count();
                $validTotal = $completed + $incomplete;

                return [
                    'id' => $proj?->id,
                    'name' => $proj?->name ?? 'Inbox / Không dự án',
                    'color' => $proj?->color ?? '#64748B',
                    'total' => $group->count(),
                    'completed' => $completed,
                    'incomplete' => $incomplete,
                    'cancelled' => $cancelled,
                    'valid_total' => $validTotal,
                    'completion_rate' => $validTotal > 0 ? round(($completed / $validTotal) * 100, 1) : null,
                    'actual_minutes' => (int) $group->sum('actual_minutes'),
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Task>  $tasks
     * @return list<array<string, mixed>>
     */
    private function buildGoalBreakdown(User $user, Collection $tasks): array
    {
        $goals = Goal::query()
            ->where('user_id', $user->id)
            ->with('tasks:id,goal_id,status')
            ->orderBy('title')
            ->get(['id', 'title', 'horizon', 'progress_mode', 'target_value', 'current_value', 'manual_progress']);

        $tasksByGoal = $tasks->whereNotNull('goal_id')->groupBy('goal_id');

        return $goals->map(function (Goal $goal) use ($tasksByGoal): array {
            /** @var Collection<int, Task> $group */
            $group = $tasksByGoal->get($goal->id, collect());
            $completed = $group->where('status', TaskStatus::Completed)->count();
            $incomplete = $group->whereIn('status', [TaskStatus::Pending, TaskStatus::InProgress, TaskStatus::OnHold])->count();
            $validTotal = $completed + $incomplete;

            return [
                'id' => $goal->id,
                'title' => $goal->title,
                'horizon_label' => $goal->horizon->label(),
                'progress_percent' => $goal->progressPercent(),
                'tasks_total' => $group->count(),
                'tasks_completed' => $completed,
                'completion_rate' => $validTotal > 0 ? round(($completed / $validTotal) * 100, 1) : null,
            ];
        })->values()->all();
    }

    /**
     * Phát hiện các công việc bị trì hoãn nhiều lần, phân tách rollover_count với delayed_days.
     *
     * @param  array<string, int|null>  $filters
     * @return list<array<string, mixed>>
     */
    private function buildDelayedTasksList(User $user, string $startStr, string $endStr, array $filters): array
    {
        $threshold = (int) config('workapp.notifications.repeated_rollover_threshold', 3);
        $tz = DateTimeHelper::appTimezone();
        $today = DateTimeHelper::nowInApp()->startOfDay();

        $query = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->where(function (Builder $q) use ($threshold, $startStr, $endStr): void {
                $q->where('rollover_count', '>=', $threshold)
                    ->orWhereHas('rollovers', function (Builder $rq) use ($startStr, $endStr): void {
                        DateTimeHelper::whereDateBetween($rq, 'to_date', $startStr, $endStr);
                    });
            })
            ->with('project:id,name,color')
            ->orderByDesc('rollover_count')
            ->limit(25);

        $this->applyTaskFilters($query, $filters);

        return $query->get(['id', 'user_id', 'project_id', 'title', 'status', 'rollover_count', 'original_scheduled_date', 'scheduled_date', 'completed_at'])->map(function (Task $task) use ($today, $tz): array {
            $delayedDays = 0;
            if ($task->original_scheduled_date !== null) {
                $orig = CarbonImmutable::parse($task->original_scheduled_date->toDateString(), $tz)->startOfDay();
                $refDate = $task->completed_at !== null
                    ? CarbonImmutable::instance($task->completed_at)->setTimezone($tz)->startOfDay()
                    : ($task->scheduled_date !== null
                        ? CarbonImmutable::parse($task->scheduled_date->toDateString(), $tz)->startOfDay()
                        : $today);

                if ($refDate->greaterThan($orig)) {
                    $delayedDays = (int) $orig->diffInDays($refDate);
                }
            }

            return [
                'id' => $task->id,
                'title' => $task->title,
                'status_label' => $task->status->label(),
                'project_name' => $task->project?->name,
                'rollover_count' => $task->rollover_count,
                'delayed_days' => $delayedDays,
                'original_date_formatted' => DateTimeHelper::formatDate($task->original_scheduled_date),
                'scheduled_date_formatted' => DateTimeHelper::formatDate($task->scheduled_date),
            ];
        })->values()->all();
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: CarbonImmutable, 3: CarbonImmutable, 4: string}
     */
    private function resolvePeriodRange(
        string $period,
        CarbonImmutable $anchor,
        mixed $customStart,
        mixed $customEnd
    ): array {
        $tz = DateTimeHelper::appTimezone();

        return match ($period) {
            'day' => [
                $anchor->startOfDay(),
                $anchor->startOfDay(),
                $anchor->subDay()->startOfDay(),
                $anchor->subDay()->startOfDay(),
                'Ngày '.$anchor->format('d/m/Y'),
            ],
            'week' => (function () use ($anchor): array {
                $s = $anchor->startOfWeek(CarbonInterface::MONDAY)->startOfDay();
                $e = $s->addDays(6);

                return [$s, $e, $s->subWeek(), $e->subWeek(), 'Tuần '.$s->format('d/m').' – '.$e->format('d/m/Y')];
            })(),
            'month' => (function () use ($anchor): array {
                $s = $anchor->startOfMonth()->startOfDay();
                $e = $anchor->endOfMonth()->startOfDay();
                $ps = $s->subMonth()->startOfMonth();

                return [$s, $e, $ps, $ps->endOfMonth()->startOfDay(), 'Tháng '.$s->format('m/Y')];
            })(),
            'quarter' => (function () use ($anchor): array {
                $s = $anchor->startOfQuarter()->startOfDay();
                $e = $anchor->endOfQuarter()->startOfDay();
                $ps = $s->subQuarter()->startOfQuarter();
                $qNum = (int) ceil($s->month / 3);

                return [$s, $e, $ps, $ps->endOfQuarter()->startOfDay(), "Quý {$qNum}/".$s->year];
            })(),
            'year' => (function () use ($anchor): array {
                $s = $anchor->startOfYear()->startOfDay();
                $e = $anchor->endOfYear()->startOfDay();
                $ps = $s->subYear()->startOfYear();

                return [$s, $e, $ps, $ps->endOfYear()->startOfDay(), 'Năm '.$s->year];
            })(),
            'custom' => (function () use ($anchor, $customStart, $customEnd, $tz): array {
                try {
                    $s = $customStart ? CarbonImmutable::parse((string) $customStart, $tz)->startOfDay() : $anchor->subDays(6)->startOfDay();
                    $e = $customEnd ? CarbonImmutable::parse((string) $customEnd, $tz)->startOfDay() : $anchor->startOfDay();
                } catch (\Throwable) {
                    $s = $anchor->subDays(6)->startOfDay();
                    $e = $anchor->startOfDay();
                }

                if ($e->lessThan($s)) {
                    [$s, $e] = [$e, $s];
                }

                $span = $s->diffInDays($e) + 1;
                $pe = $s->subDay();
                $ps = $pe->subDays($span - 1);

                return [$s, $e, $ps, $pe, 'Từ '.$s->format('d/m/Y').' đến '.$e->format('d/m/Y')];
            })(),
        };
    }

    /**
     * @param  array<string, int|null>  $filters
     */
    private function applyTaskFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }
        if (! empty($filters['goal_id'])) {
            $query->where('goal_id', $filters['goal_id']);
        }
        if (! empty($filters['tag_id'])) {
            $tagId = $filters['tag_id'];
            $query->whereHas('tags', fn (Builder $q): Builder => $q->where('tags.id', $tagId));
        }
    }

    /**
     * @param  array<string, int|null>  $filters
     */
    private function taskMatchesFilters(Task $task, array $filters): bool
    {
        if (! empty($filters['project_id']) && $task->project_id !== $filters['project_id']) {
            return false;
        }
        if (! empty($filters['goal_id']) && $task->goal_id !== $filters['goal_id']) {
            return false;
        }
        if (! empty($filters['tag_id']) && ! $task->tags->contains('id', $filters['tag_id'])) {
            return false;
        }

        return true;
    }
}
