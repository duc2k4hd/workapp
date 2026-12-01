<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\DailyPlanTaskSource;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\DailyPlans\AddDailyPlanTaskRequest;
use App\Http\Requests\DailyPlans\CloseDailyPlanRequest;
use App\Models\DailyPlan;
use App\Models\Task;
use App\Services\DailyPlanService;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DailyPlanController extends Controller
{
    public function __construct(
        private readonly DailyPlanService $dailyPlanService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $todayStr = DateTimeHelper::todayInApp();

        $requestedDate = (string) $request->query('date', $todayStr);
        $dateCarbon = CarbonImmutable::createFromFormat('Y-m-d', $requestedDate)
            ?: DateTimeHelper::nowInApp();
        $dateStr = $dateCarbon->toDateString();

        $plan = $this->dailyPlanService->findByDate($user, $dateStr);
        $stats = $this->dailyPlanService->computeStats($plan);

        $existingTaskIds = $plan?->items->pluck('task_id')->all() ?? [];

        $inboxCandidates = Task::query()
            ->where('user_id', $user->id)
            ->inbox()
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->when($existingTaskIds !== [], fn ($q) => $q->whereNotIn('id', $existingTaskIds))
            ->with('project:id,name,color')
            ->orderByDesc('is_pinned')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $projectCandidates = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereNotNull('project_id')
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->when($existingTaskIds !== [], fn ($q) => $q->whereNotIn('id', $existingTaskIds))
            ->with('project:id,name,color')
            ->orderBy('priority')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $weekStart = $dateCarbon->startOfWeek(CarbonInterface::MONDAY)->toDateString();
        $weeklyCandidates = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->when($existingTaskIds !== [], fn ($q) => $q->whereNotIn('id', $existingTaskIds))
            ->whereHas('weeklyPlanItems.weeklyPlan', function ($q) use ($user, $weekStart): void {
                $q->where('user_id', $user->id);
                DateTimeHelper::whereDateEquals($q, 'week_start_date', $weekStart);
            })
            ->limit(20)
            ->get(['id', 'title', 'priority']);

        $monthlyCandidates = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->when($existingTaskIds !== [], fn ($q) => $q->whereNotIn('id', $existingTaskIds))
            ->whereHas('monthlyPlanItems.monthlyPlan', fn ($q) => $q
                ->where('user_id', $user->id)
                ->where('year', $dateCarbon->year)
                ->where('month', $dateCarbon->month))
            ->limit(20)
            ->get(['id', 'title', 'priority']);

        $scheduledWithoutPlan = collect();
        if ($plan === null) {
            $schedQuery = Task::query()
                ->where('user_id', $user->id)
                ->notArchived();
            DateTimeHelper::whereDateEquals($schedQuery, 'scheduled_date', $dateStr);
            $scheduledWithoutPlan = $schedQuery
                ->with(['project:id,name,color', 'tags:id,name,color'])
                ->limit(100)
                ->get();
        }

        return view('daily-plans.index', [
            'plan' => $plan,
            'stats' => $stats,
            'dateStr' => $dateStr,
            'dateFormatted' => DateTimeHelper::formatDate($dateCarbon),
            'weekdayLabel' => ucfirst($dateCarbon->locale('vi')->isoFormat('dddd')),
            'prevDate' => $dateCarbon->subDay()->toDateString(),
            'nextDate' => $dateCarbon->addDay()->toDateString(),
            'todayDate' => $todayStr,
            'tomorrowDate' => CarbonImmutable::parse($todayStr)->addDay()->toDateString(),
            'inboxCandidates' => $inboxCandidates,
            'projectCandidates' => $projectCandidates,
            'weeklyCandidates' => $weeklyCandidates,
            'monthlyCandidates' => $monthlyCandidates,
            'scheduledWithoutPlan' => $scheduledWithoutPlan,
            'projects' => $user->projects()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => $user->tags()->orderBy('name')->get(['id', 'name', 'color']),
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
        ]);
    }

    public function history(Request $request): View
    {
        $user = $request->user();

        $plans = DailyPlan::query()
            ->where('user_id', $user->id)
            ->with('items.task')
            ->orderByDesc('planned_date')
            ->paginate(20);

        $planRows = $plans->getCollection()->map(fn (DailyPlan $p): array => [
            'plan' => $p,
            'stats' => $this->dailyPlanService->computeStats($p),
        ]);

        return view('daily-plans.history', [
            'plans' => $plans,
            'planRows' => $planRows,
        ]);
    }

    public function ensure(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'planned_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $user = $request->user();
        $plan = $this->dailyPlanService->getOrCreateDraft($user, (string) $data['planned_date']);

        // Đưa các task đã hẹn vào ngày này (ví dụ rollover/lên lịch trước) vào danh sách draft của kế hoạch
        $schedPlanQuery = Task::query()
            ->where('user_id', $user->id)
            ->notArchived();
        DateTimeHelper::whereDateEquals($schedPlanQuery, 'scheduled_date', (string) $data['planned_date']);
        $scheduledTasks = $schedPlanQuery->get(['id', 'user_id', 'project_id', 'priority']);

        foreach ($scheduledTasks as $task) {
            $source = $task->rollover_count > 0 ? DailyPlanTaskSource::Rollover : DailyPlanTaskSource::Manual;
            $this->dailyPlanService->addExistingTask($user, $plan, $task, $source, false);
        }

        return redirect()->route('daily-plan.index', ['date' => $data['planned_date']])
            ->with('status', 'Đã khởi tạo bản nháp kế hoạch ngày.');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'planned_date' => ['required', 'date_format:Y-m-d'],
            'main_goal' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        $plan = $this->dailyPlanService->getOrCreateDraft($request->user(), (string) $data['planned_date']);
        $this->dailyPlanService->confirm($request->user(), $plan, $data['main_goal'] ?? null, $data['note'] ?? null);

        return redirect()->route('daily-plan.index', ['date' => $data['planned_date']])
            ->with('status', 'Đã xác nhận kế hoạch ngày.');
    }

    public function markRestDay(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'planned_date' => ['required', 'date_format:Y-m-d'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);

        $plan = $this->dailyPlanService->getOrCreateDraft($request->user(), (string) $data['planned_date']);
        $this->dailyPlanService->markRestDay($request->user(), $plan, $data['note'] ?? null);

        return redirect()->route('daily-plan.index', ['date' => $data['planned_date']])
            ->with('status', 'Đã đánh dấu ngày nghỉ.');
    }

    public function close(CloseDailyPlanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $plan = $this->dailyPlanService->getOrCreateDraft($request->user(), (string) $validated['planned_date']);

        $this->dailyPlanService->close(
            $request->user(),
            $plan,
            $validated['closing_summary'] ?? null,
            isset($validated['self_rating']) ? (int) $validated['self_rating'] : null,
        );

        return redirect()->route('daily-plan.index', ['date' => $validated['planned_date']])
            ->with('status', 'Đã tổng kết kế hoạch cuối ngày.');
    }

    public function update(Request $request, DailyPlan $dailyPlan): RedirectResponse
    {
        Gate::authorize('update', $dailyPlan);

        $data = $request->validate([
            'main_goal' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:5000'],
            'closing_summary' => ['nullable', 'string', 'max:5000'],
            'self_rating' => ['nullable', 'integer', 'between:1,5'],
        ]);

        $this->dailyPlanService->updateMetadata($request->user(), $dailyPlan, $data);

        return redirect()->route('daily-plan.index', ['date' => $dailyPlan->planned_date->toDateString()])
            ->with('status', 'Đã lưu thông tin kế hoạch ngày.');
    }

    public function addTask(AddDailyPlanTaskRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $plan = $this->dailyPlanService->getOrCreateDraft($user, (string) $validated['planned_date']);

        if (! empty($validated['task_id'])) {
            $task = Task::query()->findOrFail((int) $validated['task_id']);
            Gate::authorize('view', $task);

            $source = ! empty($validated['source'])
                ? DailyPlanTaskSource::from((string) $validated['source'])
                : DailyPlanTaskSource::Manual;

            $this->dailyPlanService->addExistingTask(
                $user,
                $plan,
                $task,
                $source,
                (bool) ($validated['is_top_priority'] ?? false),
            );
        } else {
            $this->dailyPlanService->createNewTaskInPlan(
                $user,
                $plan,
                $validated,
                (bool) ($validated['is_top_priority'] ?? false),
            );
        }

        return redirect()->route('daily-plan.index', ['date' => $validated['planned_date']])
            ->with('status', 'Đã thêm công việc vào kế hoạch ngày.');
    }

    public function removeTask(DailyPlan $dailyPlan, Task $task): RedirectResponse
    {
        Gate::authorize('update', $dailyPlan);
        Gate::authorize('view', $task);

        $this->dailyPlanService->removeTaskFromPlan($dailyPlan, $task);

        return redirect()->route('daily-plan.index', ['date' => $dailyPlan->planned_date->toDateString()])
            ->with('status', 'Đã gỡ công việc khỏi kế hoạch ngày.');
    }

    public function toggleTopPriority(DailyPlan $dailyPlan, Task $task): RedirectResponse
    {
        Gate::authorize('update', $dailyPlan);
        Gate::authorize('view', $task);

        $this->dailyPlanService->toggleTopPriority($dailyPlan, $task);

        return redirect()->route('daily-plan.index', ['date' => $dailyPlan->planned_date->toDateString()])
            ->with('status', 'Đã cập nhật danh sách Top 3 ưu tiên.');
    }

    public function copyFromDate(Request $request, DailyPlan $dailyPlan): RedirectResponse
    {
        Gate::authorize('view', $dailyPlan);

        $data = $request->validate([
            'target_date' => ['required', 'date_format:Y-m-d'],
            'task_ids' => ['required', 'array', 'min:1'],
            'task_ids.*' => ['integer'],
        ], [
            'task_ids.required' => 'Vui lòng chọn ít nhất một công việc để chuyển sang.',
        ]);

        $this->dailyPlanService->copySelectedTasksToDate(
            $request->user(),
            $dailyPlan,
            (string) $data['target_date'],
            array_map('intval', $data['task_ids']),
        );

        return redirect()->route('daily-plan.index', ['date' => $data['target_date']])
            ->with('status', 'Đã đưa các công việc đã chọn vào kế hoạch ngày mới.');
    }
}
