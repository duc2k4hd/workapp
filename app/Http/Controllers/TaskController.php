<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Exceptions\TaskConflictException;
use App\Http\Requests\Tasks\BulkTaskRequest;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Models\Task;
use App\Services\TaskService;
use App\Support\DateTimeHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private readonly TaskService $taskService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $setting = $user->getOrCreateSetting();

        $scope = (string) $request->query('scope', 'all');
        $viewMode = (string) $request->query('view', $setting->default_view);
        if (! in_array($viewMode, ['list', 'kanban', 'compact'], true)) {
            $viewMode = 'list';
        }

        $groupBy = (string) $request->query('group', 'none');
        if (! in_array($groupBy, ['none', 'date', 'status', 'priority', 'project'], true)) {
            $groupBy = 'none';
        }

        $query = $this->buildFilteredQuery($user->id, $request, $scope);

        $tasks = $query
            ->with(['project:id,name,color', 'tags:id,name,color'])
            ->withCount([
                'checklists',
                'checklists as completed_checklists_count' => fn (Builder $q): Builder => $q->where('is_completed', true),
                'subtasks',
                'subtasks as completed_subtasks_count' => fn (Builder $q): Builder => $q->where('status', TaskStatus::Completed->value),
            ])
            ->orderByDesc('is_pinned')
            ->orderBy('sort_order')
            ->orderByRaw('CASE WHEN scheduled_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('scheduled_date')
            ->orderByDesc('id')
            ->paginate($viewMode === 'kanban' ? 120 : 40)
            ->withQueryString();

        $projects = $user->projects()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'color', 'status']);
        $tags = $user->tags()->orderBy('name')->get(['id', 'name', 'color']);

        $scopeTitles = [
            'all' => 'Tất Cả Công Việc',
            'inbox' => 'Inbox Công Việc',
            'today' => 'Công Việc Hôm Nay',
            'tomorrow' => 'Công Việc Ngày Mai',
            'week' => 'Công Việc Tuần Này',
            'month' => 'Công Việc Tháng Này',
            'overdue' => 'Công Việc Quá Hạn',
            'completed' => 'Công Việc Đã Hoàn Thành',
            'incomplete' => 'Công Việc Chưa Hoàn Thành',
            'archived' => 'Công Việc Đã Lưu Trữ',
        ];

        $pageHeading = $scopeTitles[$scope] ?? 'Tất Cả Công Việc';

        return view('tasks.index', [
            'tasks' => $tasks,
            'projects' => $projects,
            'tags' => $tags,
            'savedFilters' => $user->savedFilters()->get(),
            'scope' => $scope,
            'viewMode' => $viewMode,
            'groupBy' => $groupBy,
            'pageHeading' => $pageHeading,
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
            'todayDate' => DateTimeHelper::todayInApp(),
            'tomorrowDate' => DateTimeHelper::nowInApp()->addDay()->toDateString(),
        ]);
    }

    public function show(Request $request, Task $task): JsonResponse|View
    {
        Gate::authorize('view', $task);

        $task->load([
            'project:id,name,color',
            'parent:id,title,status',
            'tags:id,name,color',
            'checklists',
            'subtasks' => fn ($q) => $q->withCount('checklists'),
            'attachments',
            'reminders' => fn ($q) => $q->where('status', 'pending'),
            'rollovers' => fn ($q) => $q->limit(15),
            'activities' => fn ($q) => $q->limit(25),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'task' => $this->serializeTaskDetail($task),
            ]);
        }

        return redirect()->route('tasks.index', ['task' => $task->id]);
    }

    public function store(StoreTaskRequest $request): JsonResponse|RedirectResponse
    {
        $task = $this->taskService->create($request->user(), $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã tạo công việc mới.',
                'task' => $this->serializeTaskDetail($task),
            ], 201);
        }

        return back()->with('status', 'Đã tạo công việc mới.');
    }

    public function update(UpdateTaskRequest $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);

        try {
            $updated = $this->taskService->update($request->user(), $task, $request->validated());
        } catch (TaskConflictException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 409);
            }

            return back()->with('error', $exception->getMessage());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã cập nhật công việc.',
                'task' => $this->serializeTaskDetail($updated),
            ]);
        }

        return back()->with('status', 'Đã cập nhật công việc.');
    }

    public function complete(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);

        $result = $this->taskService->complete(
            $request->user(),
            $task,
            $request->boolean('confirm_incomplete_children')
        );

        if ($result['requires_confirmation']) {
            $message = 'Công việc này vẫn còn '
                .($result['incomplete_checklists'] ?? 0).' mục checklist và '
                .($result['incomplete_subtasks'] ?? 0).' công việc con chưa hoàn thành. Bạn vẫn muốn đánh dấu hoàn thành?';

            if ($request->expectsJson()) {
                return response()->json([
                    'requires_confirmation' => true,
                    'incomplete_checklists' => $result['incomplete_checklists'] ?? 0,
                    'incomplete_subtasks' => $result['incomplete_subtasks'] ?? 0,
                    'message' => $message,
                ], 409);
            }

            return back()->with('error', $message);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã hoàn thành công việc.',
                'task' => $this->serializeTaskDetail($result['task']),
            ]);
        }

        return back()->with('status', 'Đã hoàn thành công việc.');
    }

    public function reopen(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);

        $reopened = $this->taskService->reopen($request->user(), $task);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã mở lại công việc.',
                'task' => $this->serializeTaskDetail($reopened),
            ]);
        }

        return back()->with('status', 'Đã mở lại công việc.');
    }

    public function duplicate(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $task);

        $copy = $this->taskService->duplicate($request->user(), $task);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã nhân bản công việc.',
                'task' => $this->serializeTaskDetail($copy),
            ], 201);
        }

        return back()->with('status', 'Đã nhân bản công việc.');
    }

    public function destroy(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $task);

        $this->taskService->softDelete($request->user(), $task);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã chuyển công việc vào thùng rác.', 'task_id' => $task->id]);
        }

        return back()->with('status', 'Đã chuyển công việc vào thùng rác.');
    }

    public function restore(Request $request, int $taskId): JsonResponse|RedirectResponse
    {
        $task = Task::onlyTrashed()->findOrFail($taskId);
        Gate::authorize('restore', $task);

        $restored = $this->taskService->restore($request->user(), $task);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã khôi phục công việc.',
                'task' => $this->serializeTaskDetail($restored),
            ]);
        }

        return back()->with('status', 'Đã khôi phục công việc.');
    }

    public function archive(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);
        $task->update(['archived_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã lưu trữ công việc.']);
        }

        return back()->with('status', 'Đã lưu trữ công việc.');
    }

    public function unarchive(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);
        $task->update(['archived_at' => null]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã bỏ lưu trữ công việc.']);
        }

        return back()->with('status', 'Đã bỏ lưu trữ công việc.');
    }

    public function togglePin(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);
        $task->update(['is_pinned' => ! $task->is_pinned]);

        if ($request->expectsJson()) {
            return response()->json(['is_pinned' => $task->is_pinned]);
        }

        return back();
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'task_ids' => ['required', 'array', 'min:1'],
            'task_ids.*' => ['integer'],
        ]);

        $this->taskService->reorder($request->user(), array_map('intval', $data['task_ids']));

        return response()->json(['message' => 'Đã cập nhật thứ tự.']);
    }

    public function bulk(BulkTaskRequest $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validated();
        $count = $this->taskService->bulkAction(
            $request->user(),
            array_map('intval', $validated['task_ids']),
            (string) $validated['action'],
            $validated,
        );

        if ($request->expectsJson()) {
            return response()->json(['message' => "Đã cập nhật {$count} công việc.", 'affected' => $count]);
        }

        return back()->with('status', "Đã cập nhật {$count} công việc.");
    }

    /**
     * @return Builder<Task>
     */
    private function buildFilteredQuery(int $userId, Request $request, string $scope): Builder
    {
        $today = DateTimeHelper::nowInApp();
        $todayStr = $today->toDateString();

        $query = Task::query()->where('user_id', $userId);

        if ($scope === 'archived') {
            $query->whereNotNull('archived_at');
        } else {
            $query->notArchived();
        }

        match ($scope) {
            'inbox' => $query->whereNull('scheduled_date'),
            'today' => DateTimeHelper::whereDateEquals($query, 'scheduled_date', $todayStr),
            'tomorrow' => DateTimeHelper::whereDateEquals($query, 'scheduled_date', $today->addDay()->toDateString()),
            'week' => DateTimeHelper::whereDateBetween($query, 'scheduled_date', $today->startOfWeek()->toDateString(), $today->endOfWeek()->toDateString()),
            'month' => DateTimeHelper::whereDateBetween($query, 'scheduled_date', $today->startOfMonth()->toDateString(), $today->endOfMonth()->toDateString()),
            'overdue' => $query->overdue(),
            'completed' => $query->where('status', TaskStatus::Completed->value),
            'incomplete' => $query->whereIn('status', [
                TaskStatus::Pending->value,
                TaskStatus::InProgress->value,
                TaskStatus::OnHold->value,
            ]),
            default => null,
        };

        if ($request->filled('status') && in_array($request->query('status'), TaskStatus::values(), true)) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('priority') && in_array($request->query('priority'), TaskPriority::values(), true)) {
            $query->where('priority', $request->query('priority'));
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', (int) $request->query('project_id'));
        }

        if ($request->filled('tag_id')) {
            $tagId = (int) $request->query('tag_id');
            $query->whereHas('tags', fn (Builder $q): Builder => $q->where('tags.id', $tagId));
        }

        if ($request->filled('has_deadline') && $request->boolean('has_deadline')) {
            $query->whereNotNull('deadline');
        }

        if ($request->filled('rollover_only') && $request->boolean('rollover_only')) {
            $query->where('rollover_count', '>', 0);
        }

        if ($request->filled('date_from')) {
            DateTimeHelper::whereDateBound($query, 'scheduled_date', '>=', (string) $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            DateTimeHelper::whereDateBound($query, 'scheduled_date', '<=', (string) $request->query('date_to'));
        }

        if ($request->filled('q')) {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim((string) $request->query('q')));
            $pattern = "%{$escaped}%";
            $query->where(function (Builder $q) use ($pattern): void {
                $q->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("note LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTaskDetail(Task $task): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'note' => $task->note,
            'status' => $task->status->value,
            'status_label' => $task->status->label(),
            'priority' => $task->priority->value,
            'priority_label' => $task->priority->label(),
            'project_id' => $task->project_id,
            'goal_id' => $task->goal_id,
            'project' => $task->project ? [
                'id' => $task->project->id,
                'name' => $task->project->name,
                'color' => $task->project->color,
            ] : null,
            'parent_id' => $task->parent_id,
            'parent' => $task->parent ? [
                'id' => $task->parent->id,
                'title' => $task->parent->title,
            ] : null,
            'scheduled_date' => $task->scheduled_date?->toDateString(),
            'scheduled_date_formatted' => DateTimeHelper::formatDate($task->scheduled_date),
            'original_scheduled_date_formatted' => DateTimeHelper::formatDate($task->original_scheduled_date),
            'scheduled_start_time' => $task->scheduled_start_time ? substr((string) $task->scheduled_start_time, 0, 5) : null,
            'scheduled_end_time' => $task->scheduled_end_time ? substr((string) $task->scheduled_end_time, 0, 5) : null,
            'deadline_input' => DateTimeHelper::toAppTimezone($task->deadline)?->format('Y-m-d\TH:i'),
            'deadline_formatted' => DateTimeHelper::formatDateTime($task->deadline),
            'is_overdue' => $task->isOverdue(),
            'estimated_minutes' => $task->estimated_minutes,
            'actual_minutes' => $task->actual_minutes,
            'auto_rollover' => $task->auto_rollover,
            'rollover_count' => $task->rollover_count,
            'is_pinned' => $task->is_pinned,
            'archived_at' => $task->archived_at?->toIso8601String(),
            'updated_at' => $task->updated_at?->toIso8601String(),
            'tags' => $task->tags->map(fn ($tag): array => [
                'id' => $tag->id,
                'name' => $tag->name,
                'color' => $tag->color,
            ])->values()->all(),
            'checklists' => $task->checklists->map(fn ($item): array => [
                'id' => $item->id,
                'content' => $item->content,
                'note' => $item->note,
                'is_completed' => $item->is_completed,
                'sort_order' => $item->sort_order,
            ])->values()->all(),
            'subtasks' => $task->subtasks->map(fn (Task $sub): array => [
                'id' => $sub->id,
                'title' => $sub->title,
                'status' => $sub->status->value,
                'status_label' => $sub->status->label(),
                'priority' => $sub->priority->value,
            ])->values()->all(),
            'activities' => $task->relationLoaded('activities')
                ? $task->activities->map(fn ($act): array => [
                    'id' => $act->id,
                    'action' => $act->action,
                    'actor_type' => $act->actor_type,
                    'created_at_formatted' => DateTimeHelper::formatDateTime($act->created_at),
                ])->values()->all()
                : [],
            'rollovers' => $task->relationLoaded('rollovers')
                ? $task->rollovers->map(fn ($r): array => [
                    'id' => $r->id,
                    'from_date_formatted' => DateTimeHelper::formatDate($r->from_date),
                    'to_date_formatted' => DateTimeHelper::formatDate($r->to_date),
                    'trigger_type' => $r->trigger_type,
                ])->values()->all()
                : [],
            'attachments' => $task->relationLoaded('attachments')
                ? $task->attachments->map(fn ($att): array => [
                    'id' => $att->id,
                    'original_name' => $att->original_name,
                    'size' => $att->formattedSize(),
                    'is_image' => $att->isImage(),
                    'preview_url' => $att->previewUrl(),
                    'download_url' => route('attachments.download', $att),
                ])->values()->all()
                : [],
            'reminders' => $task->relationLoaded('reminders')
                ? $task->reminders->map(fn ($rem): array => [
                    'id' => $rem->id,
                    'remind_at_formatted' => DateTimeHelper::formatDateTime($rem->remind_at),
                    'channel' => $rem->channel,
                ])->values()->all()
                : [],
        ];
    }
}
