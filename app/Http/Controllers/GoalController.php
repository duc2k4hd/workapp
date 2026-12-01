<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\GoalHorizon;
use App\Enums\GoalProgressMode;
use App\Enums\GoalStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\Goals\StoreGoalRequest;
use App\Models\Goal;
use App\Models\GoalMilestone;
use App\Models\Task;
use App\Services\GoalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function __construct(
        private readonly GoalService $goalService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $horizonFilter = $request->query('horizon');

        $goals = Goal::query()
            ->where('user_id', $user->id)
            ->when(
                $horizonFilter && in_array($horizonFilter, GoalHorizon::values(), true),
                fn ($q) => $q->where('horizon', $horizonFilter)
            )
            ->with(['milestones', 'tasks:id,goal_id,status'])
            ->orderByRaw("CASE status WHEN 'active' THEN 1 WHEN 'paused' THEN 2 WHEN 'completed' THEN 3 ELSE 4 END")
            ->orderBy('deadline')
            ->orderByDesc('id')
            ->get();

        return view('goals.index', [
            'goals' => $goals,
            'horizons' => GoalHorizon::cases(),
            'progressModes' => GoalProgressMode::cases(),
            'statuses' => GoalStatus::cases(),
            'horizonFilter' => $horizonFilter,
        ]);
    }

    public function show(Request $request, Goal $goal): View
    {
        Gate::authorize('view', $goal);

        $goal->load([
            'milestones',
            'tasks' => fn ($q) => $q->with(['project:id,name,color', 'tags:id,name,color']),
        ]);

        $availableTasks = Task::query()
            ->where('user_id', $request->user()->id)
            ->notArchived()
            ->whereNull('goal_id')
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->orderByDesc('id')
            ->limit(25)
            ->get(['id', 'title', 'priority']);

        return view('goals.show', [
            'goal' => $goal,
            'progressPercent' => $goal->progressPercent(),
            'horizons' => GoalHorizon::cases(),
            'progressModes' => GoalProgressMode::cases(),
            'goalStatuses' => GoalStatus::cases(),
            'availableTasks' => $availableTasks,
            'projects' => $request->user()->projects()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => $request->user()->tags()->orderBy('name')->get(['id', 'name', 'color']),
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
        ]);
    }

    public function store(StoreGoalRequest $request): RedirectResponse
    {
        $goal = $this->goalService->create($request->user(), $request->validated());

        return redirect()->route('goals.show', $goal)
            ->with('status', 'Đã tạo mục tiêu mới.');
    }

    public function update(StoreGoalRequest $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $this->goalService->update($goal, $request->validated());

        return redirect()->route('goals.show', $goal)
            ->with('status', 'Đã cập nhật mục tiêu.');
    }

    public function destroy(Goal $goal): RedirectResponse
    {
        Gate::authorize('delete', $goal);

        $this->goalService->softDelete($goal);

        return redirect()->route('goals.index')
            ->with('status', 'Đã xóa mục tiêu.');
    }

    public function storeMilestone(Request $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'title.required' => 'Vui lòng nhập tên cột mốc.',
        ]);

        $this->goalService->addMilestone($goal, (string) $data['title'], $data['target_date'] ?? null);

        return back()->with('status', 'Đã thêm cột mốc mới.');
    }

    public function toggleMilestone(GoalMilestone $milestone): RedirectResponse
    {
        $goal = $milestone->goal()->firstOrFail();
        Gate::authorize('update', $goal);

        $this->goalService->toggleMilestone($milestone);

        return back()->with('status', 'Đã cập nhật trạng thái cột mốc.');
    }

    public function destroyMilestone(GoalMilestone $milestone): RedirectResponse
    {
        $goal = $milestone->goal()->firstOrFail();
        Gate::authorize('update', $goal);

        $milestone->delete();

        return back()->with('status', 'Đã xóa cột mốc.');
    }

    public function attachTask(Request $request, Goal $goal): RedirectResponse
    {
        Gate::authorize('update', $goal);

        $data = $request->validate([
            'task_id' => ['required', 'integer'],
        ]);

        $task = Task::query()->findOrFail((int) $data['task_id']);
        Gate::authorize('update', $task);

        $task->update(['goal_id' => $goal->id]);

        return back()->with('status', 'Đã liên kết công việc vào mục tiêu.');
    }

    public function detachTask(Goal $goal, Task $task): RedirectResponse
    {
        Gate::authorize('update', $goal);
        Gate::authorize('update', $task);

        if ($task->goal_id === $goal->id) {
            $task->update(['goal_id' => null]);
        }

        return back()->with('status', 'Đã gỡ công việc khỏi mục tiêu.');
    }
}
