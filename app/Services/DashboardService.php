<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        private readonly DailyPlanService $dailyPlanService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildSummary(User $user): array
    {
        $nowApp = DateTimeHelper::nowInApp();
        $todayDate = $nowApp->toDateString();

        $todayPlan = $this->dailyPlanService->findByDate($user, $todayDate);
        $planStats = $this->dailyPlanService->computeStats($todayPlan);

        $todayTasks = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereDate('scheduled_date', $todayDate)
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
            ->get();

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

        $inboxCount = Task::query()
            ->where('user_id', $user->id)
            ->inbox()
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->count();

        $todayStats = $this->computeTaskListStats($todayTasks);

        return [
            'todayDate' => $todayDate,
            'todayFormatted' => $nowApp->format((string) config('workapp.formats.date', 'd/m/Y')),
            'weekdayLabel' => ucfirst($nowApp->isoFormat('dddd')),
            'todayPlan' => $todayPlan,
            'planStats' => $planStats,
            'todayTasks' => $todayTasks,
            'todayStats' => $todayStats,
            'overdueTasks' => $overdueTasks,
            'highPriorityTasks' => $highPriorityTasks,
            'rolledOverCount' => $rolledOverToday->count(),
            'repeatedDelayedTasks' => $repeatedDelayedTasks,
            'inboxCount' => $inboxCount,
        ];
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
