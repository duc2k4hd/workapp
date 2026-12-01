<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Exceptions\TaskConflictException;
use App\Models\Goal;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskService
{
    public function __construct(
        private readonly ActivityLogService $activityLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Task
    {
        return DB::transaction(function () use ($user, $data): Task {
            $setting = $user->getOrCreateSetting();

            $projectId = $this->resolveOwnedProjectId($user, $data['project_id'] ?? null);
            $goalId = $this->resolveOwnedGoalId($user, $data['goal_id'] ?? null);
            $parentId = $this->resolveOwnedParentId($user, $data['parent_id'] ?? null);
            $scheduledDate = $data['scheduled_date'] ?? null;

            $statusValue = $data['status'] ?? $setting->default_task_status->value;
            $status = TaskStatus::from($statusValue);

            $task = Task::query()->create([
                'user_id' => $user->id,
                'project_id' => $projectId,
                'goal_id' => $goalId,
                'parent_id' => $parentId,
                'title' => trim((string) $data['title']),
                'description' => $data['description'] ?? null,
                'note' => $data['note'] ?? null,
                'status' => $status->value,
                'priority' => $data['priority'] ?? $setting->default_task_priority->value,
                'scheduled_date' => $scheduledDate,
                'original_scheduled_date' => $scheduledDate,
                'scheduled_start_time' => $data['scheduled_start_time'] ?? null,
                'scheduled_end_time' => $data['scheduled_end_time'] ?? null,
                'deadline' => $this->parseDeadlineToUtc($data['deadline'] ?? null),
                'estimated_minutes' => $data['estimated_minutes'] ?? $setting->default_estimated_minutes,
                'auto_rollover' => array_key_exists('auto_rollover', $data)
                    ? (bool) $data['auto_rollover']
                    : $setting->auto_rollover_enabled,
                'is_pinned' => (bool) ($data['is_pinned'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'completed_at' => $status === TaskStatus::Completed ? now() : null,
            ]);

            if (! empty($data['tag_ids']) && is_array($data['tag_ids'])) {
                $this->syncOwnedTags($user, $task, $data['tag_ids']);
            }

            if (! empty($data['checklists']) && is_array($data['checklists'])) {
                foreach (array_values($data['checklists']) as $index => $content) {
                    $trimmed = trim((string) $content);
                    if ($trimmed !== '') {
                        $task->checklists()->create([
                            'content' => $trimmed,
                            'sort_order' => $index,
                        ]);
                    }
                }
            }

            $this->activityLog->record($user->id, $task, 'task.created', null, [
                'title' => $task->title,
                'status' => $task->status->value,
                'priority' => $task->priority->value,
                'scheduled_date' => $task->scheduled_date?->toDateString(),
            ]);

            return $task->load(['project', 'tags', 'checklists', 'subtasks']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws TaskConflictException
     * @throws ValidationException
     */
    public function update(User $user, Task $task, array $data): Task
    {
        return DB::transaction(function () use ($user, $task, $data): Task {
            /** @var Task $locked */
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            if (! empty($data['expected_updated_at']) && $locked->updated_at !== null) {
                $expected = CarbonImmutable::parse((string) $data['expected_updated_at'])->timestamp;
                if ($locked->updated_at->timestamp !== $expected) {
                    throw new TaskConflictException;
                }
            }

            if (array_key_exists('parent_id', $data)) {
                $candidateParentId = $this->resolveOwnedParentId($user, $data['parent_id']);
                if ($locked->wouldCreateCycle($candidateParentId)) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Không thể chọn công việc con hoặc chính công việc này làm công việc cha.',
                    ]);
                }
            }

            $oldSnapshot = $this->activitySnapshot($locked);
            $updates = [];

            foreach (['title', 'description', 'note', 'scheduled_start_time', 'scheduled_end_time'] as $field) {
                if (array_key_exists($field, $data)) {
                    $updates[$field] = $field === 'title' ? trim((string) $data[$field]) : $data[$field];
                }
            }

            if (array_key_exists('project_id', $data)) {
                $updates['project_id'] = $this->resolveOwnedProjectId($user, $data['project_id']);
            }

            if (array_key_exists('goal_id', $data)) {
                $updates['goal_id'] = $this->resolveOwnedGoalId($user, $data['goal_id']);
            }

            if (array_key_exists('parent_id', $data)) {
                $updates['parent_id'] = $this->resolveOwnedParentId($user, $data['parent_id']);
            }

            if (array_key_exists('priority', $data)) {
                $updates['priority'] = TaskPriority::from((string) $data['priority'])->value;
            }

            if (array_key_exists('estimated_minutes', $data)) {
                $updates['estimated_minutes'] = $data['estimated_minutes'] !== null
                    ? (int) $data['estimated_minutes']
                    : null;
            }

            if (array_key_exists('auto_rollover', $data)) {
                $updates['auto_rollover'] = (bool) $data['auto_rollover'];
            }

            if (array_key_exists('is_pinned', $data)) {
                $updates['is_pinned'] = (bool) $data['is_pinned'];
            }

            // Đổi scheduled_date không làm thay đổi deadline.
            if (array_key_exists('scheduled_date', $data)) {
                $updates['scheduled_date'] = $data['scheduled_date'];
                if ($locked->original_scheduled_date === null && $data['scheduled_date'] !== null) {
                    $updates['original_scheduled_date'] = $data['scheduled_date'];
                }
            }

            if (array_key_exists('deadline', $data)) {
                $updates['deadline'] = $this->parseDeadlineToUtc($data['deadline']);
            }

            if (array_key_exists('status', $data)) {
                $newStatus = TaskStatus::from((string) $data['status']);
                $updates['status'] = $newStatus->value;
                if ($newStatus === TaskStatus::Completed && $locked->status !== TaskStatus::Completed) {
                    $updates['completed_at'] = now();
                } elseif ($newStatus !== TaskStatus::Completed && $locked->status === TaskStatus::Completed) {
                    $updates['completed_at'] = null;
                }
                if ($newStatus === TaskStatus::InProgress && $locked->started_at === null) {
                    $updates['started_at'] = now();
                }
            }

            if ($updates !== []) {
                $locked->update($updates);
            }

            if (array_key_exists('tag_ids', $data) && is_array($data['tag_ids'])) {
                $this->syncOwnedTags($user, $locked, $data['tag_ids']);
            }

            $newSnapshot = $this->activitySnapshot($locked->fresh());
            $changes = $this->diffSnapshots($oldSnapshot, $newSnapshot);

            if ($changes['old'] !== [] || $changes['new'] !== []) {
                $this->activityLog->record($user->id, $locked, 'task.updated', $changes['old'], $changes['new']);
            }

            return $locked->load(['project', 'tags', 'checklists', 'subtasks']);
        });
    }

    /**
     * Hoàn thành công việc. Cảnh báo nếu còn checklist hoặc subtask chưa hoàn thành.
     *
     * @return array{requires_confirmation: bool, incomplete_checklists?: int, incomplete_subtasks?: int, task: Task}
     */
    public function complete(User $user, Task $task, bool $confirmIncompleteChildren = false): array
    {
        return DB::transaction(function () use ($user, $task, $confirmIncompleteChildren): array {
            /** @var Task $locked */
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();

            $incompleteChecklists = $locked->checklists()->where('is_completed', false)->count();
            $incompleteSubtasks = $locked->subtasks()
                ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
                ->count();

            if (! $confirmIncompleteChildren && ($incompleteChecklists > 0 || $incompleteSubtasks > 0)) {
                return [
                    'requires_confirmation' => true,
                    'incomplete_checklists' => $incompleteChecklists,
                    'incomplete_subtasks' => $incompleteSubtasks,
                    'task' => $locked,
                ];
            }

            $oldStatus = $locked->status->value;
            $locked->update([
                'status' => TaskStatus::Completed->value,
                'completed_at' => now(),
            ]);

            $this->activityLog->record($user->id, $locked, 'task.completed', [
                'status' => $oldStatus,
            ], [
                'status' => TaskStatus::Completed->value,
            ]);

            return [
                'requires_confirmation' => false,
                'task' => $locked->fresh(['project', 'tags', 'checklists', 'subtasks']),
            ];
        });
    }

    /**
     * Mở lại công việc đã hoàn thành hoặc hủy, giữ nguyên trạng thái checklist đã tick.
     */
    public function reopen(User $user, Task $task): Task
    {
        return DB::transaction(function () use ($user, $task): Task {
            /** @var Task $locked */
            $locked = Task::query()->whereKey($task->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->status->value;

            $locked->update([
                'status' => TaskStatus::Pending->value,
                'completed_at' => null,
            ]);

            $this->activityLog->record($user->id, $locked, 'task.reopened', [
                'status' => $oldStatus,
            ], [
                'status' => TaskStatus::Pending->value,
            ]);

            return $locked->fresh(['project', 'tags', 'checklists', 'subtasks']);
        });
    }

    public function duplicate(User $user, Task $task): Task
    {
        return DB::transaction(function () use ($user, $task): Task {
            $task->loadMissing(['tags', 'checklists']);

            $copy = Task::query()->create([
                'user_id' => $user->id,
                'project_id' => $task->project_id,
                'parent_id' => $task->parent_id,
                'title' => $task->title.' (Bản sao)',
                'description' => $task->description,
                'note' => $task->note,
                'status' => TaskStatus::Pending->value,
                'priority' => $task->priority->value,
                'scheduled_date' => $task->scheduled_date?->toDateString(),
                'original_scheduled_date' => $task->scheduled_date?->toDateString(),
                'scheduled_start_time' => $task->scheduled_start_time,
                'scheduled_end_time' => $task->scheduled_end_time,
                'deadline' => $task->deadline,
                'estimated_minutes' => $task->estimated_minutes,
                'auto_rollover' => $task->auto_rollover,
                'rollover_count' => 0,
                'is_pinned' => false,
            ]);

            if ($task->tags->isNotEmpty()) {
                $copy->tags()->sync($task->tags->pluck('id')->all());
            }

            foreach ($task->checklists as $item) {
                $copy->checklists()->create([
                    'content' => $item->content,
                    'note' => $item->note,
                    'is_completed' => false,
                    'sort_order' => $item->sort_order,
                ]);
            }

            $this->activityLog->record($user->id, $copy, 'task.duplicated', null, [
                'source_task_id' => $task->id,
            ]);

            return $copy->load(['project', 'tags', 'checklists', 'subtasks']);
        });
    }

    public function softDelete(User $user, Task $task): void
    {
        DB::transaction(function () use ($user, $task): void {
            $task->delete();
            $this->activityLog->record($user->id, $task, 'task.deleted');
        });
    }

    public function restore(User $user, Task $task): Task
    {
        return DB::transaction(function () use ($user, $task): Task {
            $task->restore();
            $this->activityLog->record($user->id, $task, 'task.restored');

            return $task->fresh();
        });
    }

    public function reschedule(User $user, Task $task, ?string $scheduledDate): Task
    {
        return $this->update($user, $task, [
            'scheduled_date' => $scheduledDate,
        ]);
    }

    /**
     * Sắp xếp lại thứ tự task trong danh sách.
     *
     * @param  list<int>  $orderedTaskIds
     */
    public function reorder(User $user, array $orderedTaskIds): void
    {
        DB::transaction(function () use ($user, $orderedTaskIds): void {
            foreach (array_values($orderedTaskIds) as $index => $taskId) {
                Task::query()
                    ->where('user_id', $user->id)
                    ->whereKey($taskId)
                    ->update(['sort_order' => $index]);
            }
        });
    }

    /**
     * Thao tác hàng loạt trên danh sách task thuộc sở hữu của người dùng.
     *
     * @param  list<int>  $taskIds
     * @param  array<string, mixed>  $payload
     */
    public function bulkAction(User $user, array $taskIds, string $action, array $payload = []): int
    {
        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->whereIn('id', $taskIds)
            ->get();

        $affected = 0;

        DB::transaction(function () use ($user, $tasks, $action, $payload, &$affected): void {
            foreach ($tasks as $task) {
                match ($action) {
                    'complete' => $this->complete($user, $task, true),
                    'reopen' => $this->reopen($user, $task),
                    'delete' => $this->softDelete($user, $task),
                    'archive' => $task->update(['archived_at' => now()]),
                    'unarchive' => $task->update(['archived_at' => null]),
                    'move_date' => $this->reschedule($user, $task, $payload['scheduled_date'] ?? null),
                    'set_priority' => $this->update($user, $task, ['priority' => $payload['priority']]),
                    'move_project' => $this->update($user, $task, ['project_id' => $payload['project_id'] ?? null]),
                    default => null,
                };
                $affected++;
            }
        });

        return $affected;
    }

    private function resolveOwnedProjectId(User $user, mixed $projectId): ?int
    {
        if ($projectId === null || $projectId === '') {
            return null;
        }

        $project = Project::query()
            ->where('user_id', $user->id)
            ->whereKey((int) $projectId)
            ->first();

        if ($project === null) {
            throw ValidationException::withMessages([
                'project_id' => 'Dự án được chọn không hợp lệ.',
            ]);
        }

        return $project->id;
    }

    private function resolveOwnedGoalId(User $user, mixed $goalId): ?int
    {
        if ($goalId === null || $goalId === '') {
            return null;
        }

        $goal = Goal::query()
            ->where('user_id', $user->id)
            ->whereKey((int) $goalId)
            ->first();

        if ($goal === null) {
            throw ValidationException::withMessages([
                'goal_id' => 'Mục tiêu được chọn không hợp lệ.',
            ]);
        }

        return $goal->id;
    }

    private function resolveOwnedParentId(User $user, mixed $parentId): ?int
    {
        if ($parentId === null || $parentId === '') {
            return null;
        }

        $parent = Task::query()
            ->where('user_id', $user->id)
            ->whereKey((int) $parentId)
            ->first();

        if ($parent === null) {
            throw ValidationException::withMessages([
                'parent_id' => 'Công việc cha được chọn không hợp lệ.',
            ]);
        }

        return $parent->id;
    }

    /**
     * @param  list<mixed>  $tagIds
     */
    private function syncOwnedTags(User $user, Task $task, array $tagIds): void
    {
        $validIds = Tag::query()
            ->where('user_id', $user->id)
            ->whereIn('id', array_map('intval', $tagIds))
            ->pluck('id')
            ->all();

        $task->tags()->sync($validIds);
    }

    private function parseDeadlineToUtc(mixed $deadline): ?CarbonImmutable
    {
        if ($deadline === null || $deadline === '') {
            return null;
        }

        return CarbonImmutable::parse((string) $deadline, DateTimeHelper::appTimezone())
            ->setTimezone('UTC');
    }

    /**
     * @return array<string, mixed>
     */
    private function activitySnapshot(Task $task): array
    {
        return [
            'title' => $task->title,
            'status' => $task->status->value,
            'priority' => $task->priority->value,
            'project_id' => $task->project_id,
            'goal_id' => $task->goal_id,
            'parent_id' => $task->parent_id,
            'scheduled_date' => $task->scheduled_date?->toDateString(),
            'deadline' => $task->deadline?->toIso8601String(),
            'auto_rollover' => $task->auto_rollover,
            'is_pinned' => $task->is_pinned,
        ];
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array{old: array<string, mixed>, new: array<string, mixed>}
     */
    private function diffSnapshots(array $old, array $new): array
    {
        $oldDiff = [];
        $newDiff = [];

        foreach ($new as $key => $value) {
            if (($old[$key] ?? null) !== $value) {
                $oldDiff[$key] = $old[$key] ?? null;
                $newDiff[$key] = $value;
            }
        }

        return ['old' => $oldDiff, 'new' => $newDiff];
    }
}
