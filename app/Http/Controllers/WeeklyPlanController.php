<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PlanStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\WeeklyPlan;
use App\Services\WeeklyPlanService;
use App\Support\DateTimeHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WeeklyPlanController extends Controller
{
    public function __construct(
        private readonly WeeklyPlanService $weeklyPlanService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $todayStr = DateTimeHelper::todayInApp();
        $requestedDate = (string) $request->query('date', $todayStr);

        $weekStart = $this->weeklyPlanService->normalizeWeekStart($requestedDate);
        $weekEnd = $weekStart->addDays(6);

        $plan = $this->weeklyPlanService->findByDate($user, $weekStart->toDateString());
        $stats = $this->weeklyPlanService->computeStats($user, $weekStart, $plan);

        $days = [];
        $viDayNames = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ nhật'];
        for ($i = 0; $i < 7; $i++) {
            $d = $weekStart->addDays($i);
            $days[] = [
                'date' => $d->toDateString(),
                'label' => $viDayNames[$i],
                'formatted' => $d->format('d/m'),
                'is_today' => $d->toDateString() === $todayStr,
                'load' => $stats['daily_loads'][$d->toDateString()] ?? 0,
            ];
        }

        $existingTaskIds = $plan?->items->pluck('task_id')->all() ?? [];
        $inboxCandidates = Task::query()
            ->where('user_id', $user->id)
            ->inbox()
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->when($existingTaskIds !== [], fn ($q) => $q->whereNotIn('id', $existingTaskIds))
            ->orderByDesc('id')
            ->limit(25)
            ->get(['id', 'title', 'priority']);

        return view('weekly-plans.index', [
            'plan' => $plan,
            'stats' => $stats,
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'weekStartStr' => $weekStart->toDateString(),
            'prevWeekDate' => $weekStart->subWeek()->toDateString(),
            'nextWeekDate' => $weekStart->addWeek()->toDateString(),
            'days' => $days,
            'inboxCandidates' => $inboxCandidates,
            'projects' => $user->projects()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => $user->tags()->orderBy('name')->get(['id', 'name', 'color']),
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
        ]);
    }

    public function ensure(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'week_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $plan = $this->weeklyPlanService->getOrCreateDraft($request->user(), (string) $data['week_date']);

        return redirect()->route('weekly-plan.index', ['date' => $plan->week_start_date->toDateString()])
            ->with('status', 'Đã khởi tạo bản nháp kế hoạch tuần.');
    }

    public function update(Request $request, WeeklyPlan $weeklyPlan): RedirectResponse
    {
        Gate::authorize('update', $weeklyPlan);

        $data = $request->validate([
            'main_goal' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'closing_summary' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'in:draft,confirmed,closed'],
        ]);

        $weeklyPlan->update($data);

        return redirect()->route('weekly-plan.index', ['date' => $weeklyPlan->week_start_date->toDateString()])
            ->with('status', 'Đã cập nhật kế hoạch tuần.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'week_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $plan = $this->weeklyPlanService->getOrCreateDraft($request->user(), (string) $data['week_date']);
        $plan->update(['status' => PlanStatus::Confirmed->value]);

        return redirect()->route('weekly-plan.index', ['date' => $plan->week_start_date->toDateString()])
            ->with('status', 'Đã xác nhận kế hoạch tuần.');
    }

    public function close(Request $request, WeeklyPlan $weeklyPlan): RedirectResponse
    {
        Gate::authorize('update', $weeklyPlan);

        $data = $request->validate([
            'closing_summary' => ['nullable', 'string', 'max:5000'],
        ]);

        $weeklyPlan->update([
            'status' => PlanStatus::Closed->value,
            'closing_summary' => $data['closing_summary'] ?? $weeklyPlan->closing_summary,
        ]);

        return redirect()->route('weekly-plan.index', ['date' => $weeklyPlan->week_start_date->toDateString()])
            ->with('status', 'Đã tổng kết kế hoạch tuần.');
    }

    public function addTask(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'week_date' => ['required', 'date_format:Y-m-d'],
            'task_id' => ['nullable', 'integer'],
            'title' => ['required_without:task_id', 'nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'in:P1,P2,P3,P4'],
            'assigned_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $user = $request->user();
        $plan = $this->weeklyPlanService->getOrCreateDraft($user, (string) $data['week_date']);
        $assignedDate = $data['assigned_date'] ?? null;

        if (! empty($data['task_id'])) {
            $task = Task::query()->findOrFail((int) $data['task_id']);
            Gate::authorize('view', $task);
            $this->weeklyPlanService->addExistingTask($user, $plan, $task, $assignedDate);
        } else {
            $this->weeklyPlanService->createNewTaskInWeek($user, $plan, $data, $assignedDate);
        }

        return redirect()->route('weekly-plan.index', ['date' => $plan->week_start_date->toDateString()])
            ->with('status', 'Đã thêm công việc vào kế hoạch tuần.');
    }

    public function assignDate(Request $request, WeeklyPlan $weeklyPlan, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $weeklyPlan);
        Gate::authorize('view', $task);

        $data = $request->validate([
            'assigned_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $this->weeklyPlanService->assignDate($request->user(), $weeklyPlan, $task, $data['assigned_date'] ?? null);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã cập nhật ngày thực hiện trong tuần.']);
        }

        return redirect()->route('weekly-plan.index', ['date' => $weeklyPlan->week_start_date->toDateString()])
            ->with('status', 'Đã phân bổ công việc vào ngày trong tuần.');
    }

    public function removeTask(WeeklyPlan $weeklyPlan, Task $task): RedirectResponse
    {
        Gate::authorize('update', $weeklyPlan);
        Gate::authorize('view', $task);

        $this->weeklyPlanService->removeTask($weeklyPlan, $task);

        return redirect()->route('weekly-plan.index', ['date' => $weeklyPlan->week_start_date->toDateString()])
            ->with('status', 'Đã gỡ công việc khỏi kế hoạch tuần.');
    }
}
