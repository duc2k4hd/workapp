<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PlanStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\MonthlyPlan;
use App\Models\Task;
use App\Services\MonthlyPlanService;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MonthlyPlanController extends Controller
{
    public function __construct(
        private readonly MonthlyPlanService $monthlyPlanService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $nowApp = DateTimeHelper::nowInApp();

        $year = max(2020, min(2100, (int) $request->query('year', $nowApp->year)));
        $month = max(1, min(12, (int) $request->query('month', $nowApp->month)));

        $currentDate = CarbonImmutable::create($year, $month, 1);
        $prevMonth = $currentDate->subMonth();
        $nextMonth = $currentDate->addMonth();

        $plan = $this->monthlyPlanService->findByYearMonth($user, $year, $month);
        $stats = $this->monthlyPlanService->computeStats($user, $year, $month, $plan);

        $prevPlan = $this->monthlyPlanService->findByYearMonth($user, $prevMonth->year, $prevMonth->month);
        $prevStats = $this->monthlyPlanService->computeStats($user, $prevMonth->year, $prevMonth->month, $prevPlan);

        $existingTaskIds = $plan?->items->pluck('task_id')->all() ?? [];
        $candidates = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->when($existingTaskIds !== [], fn ($q) => $q->whereNotIn('id', $existingTaskIds))
            ->with('project:id,name,color')
            ->orderBy('priority')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('monthly-plans.index', [
            'plan' => $plan,
            'stats' => $stats,
            'prevStats' => $prevStats,
            'year' => $year,
            'month' => $month,
            'prevYear' => $prevMonth->year,
            'prevMonth' => $prevMonth->month,
            'nextYear' => $nextMonth->year,
            'nextMonth' => $nextMonth->month,
            'candidates' => $candidates,
            'projects' => $user->projects()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => $user->tags()->orderBy('name')->get(['id', 'name', 'color']),
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
        ]);
    }

    public function ensure(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2020,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
        ]);

        $this->monthlyPlanService->getOrCreateDraft($request->user(), (int) $data['year'], (int) $data['month']);

        return redirect()->route('monthly-plan.index', ['year' => $data['year'], 'month' => $data['month']])
            ->with('status', 'Đã khởi tạo bản nháp kế hoạch tháng.');
    }

    public function update(Request $request, MonthlyPlan $monthlyPlan): RedirectResponse
    {
        Gate::authorize('update', $monthlyPlan);

        $data = $request->validate([
            'main_goal' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'closing_summary' => ['nullable', 'string', 'max:5000'],
        ]);

        $monthlyPlan->update($data);

        return redirect()->route('monthly-plan.index', ['year' => $monthlyPlan->year, 'month' => $monthlyPlan->month])
            ->with('status', 'Đã cập nhật kế hoạch tháng.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2020,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
        ]);

        $plan = $this->monthlyPlanService->getOrCreateDraft($request->user(), (int) $data['year'], (int) $data['month']);
        $plan->update(['status' => PlanStatus::Confirmed->value]);

        return redirect()->route('monthly-plan.index', ['year' => $data['year'], 'month' => $data['month']])
            ->with('status', 'Đã xác nhận kế hoạch tháng.');
    }

    public function close(Request $request, MonthlyPlan $monthlyPlan): RedirectResponse
    {
        Gate::authorize('update', $monthlyPlan);

        $data = $request->validate([
            'closing_summary' => ['nullable', 'string', 'max:5000'],
        ]);

        $monthlyPlan->update([
            'status' => PlanStatus::Closed->value,
            'closing_summary' => $data['closing_summary'] ?? $monthlyPlan->closing_summary,
        ]);

        return redirect()->route('monthly-plan.index', ['year' => $monthlyPlan->year, 'month' => $monthlyPlan->month])
            ->with('status', 'Đã tổng kết kế hoạch tháng.');
    }

    public function addTask(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2020,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'task_id' => ['nullable', 'integer'],
            'title' => ['required_without:task_id', 'nullable', 'string', 'max:255'],
            'priority' => ['nullable', 'in:P1,P2,P3,P4'],
            'target_week_number' => ['nullable', 'integer', 'between:1,6'],
            'deadline' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $plan = $this->monthlyPlanService->getOrCreateDraft($user, (int) $data['year'], (int) $data['month']);
        $weekNum = isset($data['target_week_number']) ? (int) $data['target_week_number'] : null;

        if (! empty($data['task_id'])) {
            $task = Task::query()->findOrFail((int) $data['task_id']);
            Gate::authorize('view', $task);
            $this->monthlyPlanService->addExistingTask($user, $plan, $task, $weekNum);
        } else {
            $this->monthlyPlanService->createNewTaskInMonth($user, $plan, $data, $weekNum);
        }

        return redirect()->route('monthly-plan.index', ['year' => $data['year'], 'month' => $data['month']])
            ->with('status', 'Đã thêm công việc vào kế hoạch tháng.');
    }

    public function removeTask(MonthlyPlan $monthlyPlan, Task $task): RedirectResponse
    {
        Gate::authorize('update', $monthlyPlan);
        Gate::authorize('view', $task);

        $this->monthlyPlanService->removeTask($monthlyPlan, $task);

        return redirect()->route('monthly-plan.index', ['year' => $monthlyPlan->year, 'month' => $monthlyPlan->month])
            ->with('status', 'Đã gỡ công việc khỏi kế hoạch tháng.');
    }
}
