<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService,
        private readonly ProjectService $projectService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $setting = $user->getOrCreateSetting();

        $trashedTasks = Task::onlyTrashed()
            ->where('user_id', $user->id)
            ->with('project:id,name')
            ->latest('deleted_at')
            ->paginate(30);

        $trashedProjects = Project::onlyTrashed()
            ->where('user_id', $user->id)
            ->latest('deleted_at')
            ->get();

        return view('trash.index', [
            'trashedTasks' => $trashedTasks,
            'trashedProjects' => $trashedProjects,
            'retentionDays' => $setting->trash_retention_days,
        ]);
    }

    public function restoreTask(Request $request, int $taskId): RedirectResponse
    {
        $task = Task::onlyTrashed()->findOrFail($taskId);
        Gate::authorize('restore', $task);

        $this->taskService->restore($request->user(), $task);

        return back()->with('status', 'Đã khôi phục công việc.');
    }

    public function forceDeleteTask(int $taskId): RedirectResponse
    {
        $task = Task::onlyTrashed()->findOrFail($taskId);
        Gate::authorize('forceDelete', $task);

        $task->forceDelete();

        return back()->with('status', 'Đã xóa vĩnh viễn công việc.');
    }

    public function restoreProject(int $projectId): RedirectResponse
    {
        $project = Project::onlyTrashed()->findOrFail($projectId);
        Gate::authorize('restore', $project);

        $this->projectService->restore($project);

        return back()->with('status', 'Đã khôi phục dự án.');
    }

    public function forceDeleteProject(int $projectId): RedirectResponse
    {
        $project = Project::onlyTrashed()->findOrFail($projectId);
        Gate::authorize('forceDelete', $project);

        $project->forceDelete();

        return back()->with('status', 'Đã xóa vĩnh viễn dự án.');
    }

    public function bulkRestoreTasks(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'task_ids' => ['required', 'array', 'min:1'],
            'task_ids.*' => ['integer'],
        ], [
            'task_ids.required' => 'Vui lòng chọn ít nhất một công việc để khôi phục.',
        ]);

        $tasks = Task::onlyTrashed()
            ->where('user_id', $request->user()->id)
            ->whereIn('id', array_map('intval', $data['task_ids']))
            ->get();

        foreach ($tasks as $task) {
            $this->taskService->restore($request->user(), $task);
        }

        return back()->with('status', 'Đã khôi phục '.count($tasks).' công việc.');
    }
}
