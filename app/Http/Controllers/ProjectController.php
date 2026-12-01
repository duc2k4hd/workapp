<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projectService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = $request->query('status');

        $projects = Project::query()
            ->where('user_id', $user->id)
            ->when(
                $statusFilter && in_array($statusFilter, ProjectStatus::values(), true),
                fn (Builder $q): Builder => $q->where('status', $statusFilter),
                fn (Builder $q): Builder => $q->where('status', '!=', ProjectStatus::Archived->value)
            )
            ->withCount([
                'tasks' => fn (Builder $q): Builder => $q->where('status', '!=', TaskStatus::Cancelled->value),
                'tasks as completed_tasks_count' => fn (Builder $q): Builder => $q->where('status', TaskStatus::Completed->value),
            ])
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        return view('projects.index', [
            'projects' => $projects,
            'statuses' => ProjectStatus::cases(),
            'statusFilter' => $statusFilter,
        ]);
    }

    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        $tab = in_array($request->query('tab'), ['overview', 'tasks', 'kanban'], true)
            ? (string) $request->query('tab')
            : 'tasks';

        $tasks = $project->tasks()
            ->notArchived()
            ->with(['tags:id,name,color'])
            ->withCount([
                'checklists',
                'checklists as completed_checklists_count' => fn (Builder $q): Builder => $q->where('is_completed', true),
            ])
            ->orderByDesc('is_pinned')
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        $totalValid = $tasks->where('status', '!=', TaskStatus::Cancelled)->count();
        $completedCount = $tasks->where('status', TaskStatus::Completed)->count();
        $progressPercent = $totalValid > 0 ? (int) round(($completedCount / $totalValid) * 100) : 0;

        return view('projects.show', [
            'project' => $project,
            'tasks' => $tasks,
            'tab' => $tab,
            'totalValid' => $totalValid,
            'completedCount' => $completedCount,
            'progressPercent' => $progressPercent,
            'projectStatuses' => ProjectStatus::cases(),
            'taskStatuses' => TaskStatus::cases(),
            'taskPriorities' => TaskPriority::cases(),
            'projects' => $request->user()->projects()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => $request->user()->tags()->orderBy('name')->get(['id', 'name', 'color']),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = $this->projectService->create($request->user(), $request->validated());

        return redirect()->route('projects.show', $project)
            ->with('status', 'Đã tạo dự án mới.');
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $this->projectService->update($project, $request->validated());

        return back()->with('status', 'Đã cập nhật dự án.');
    }

    public function archive(Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);

        $this->projectService->archive($project);

        return redirect()->route('projects.index')
            ->with('status', 'Đã lưu trữ dự án. Các công việc bên trong vẫn được giữ nguyên.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $this->projectService->softDelete($project);

        return redirect()->route('projects.index')
            ->with('status', 'Đã chuyển dự án vào thùng rác. Các công việc liên kết vẫn được giữ nguyên.');
    }
}
