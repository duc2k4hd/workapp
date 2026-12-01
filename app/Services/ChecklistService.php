<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChecklistService
{
    public function __construct(
        private readonly TaskService $taskService,
    ) {}

    public function add(Task $task, string $content, ?string $note = null): TaskChecklist
    {
        $maxSort = (int) ($task->checklists()->max('sort_order') ?? -1);

        return $task->checklists()->create([
            'content' => trim($content),
            'note' => $note,
            'is_completed' => false,
            'sort_order' => $maxSort + 1,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(TaskChecklist $item, array $data): TaskChecklist
    {
        $updates = [];
        if (array_key_exists('content', $data)) {
            $updates['content'] = trim((string) $data['content']);
        }
        if (array_key_exists('note', $data)) {
            $updates['note'] = $data['note'];
        }

        if ($updates !== []) {
            $item->update($updates);
        }

        return $item->fresh();
    }

    /**
     * Toggle trạng thái checklist. Không tự động ghi đè task cha trừ khi setting bật.
     *
     * @return array{item: TaskChecklist, all_completed: bool, suggest_complete_parent: bool, auto_completed_parent: bool}
     */
    public function toggle(User $user, TaskChecklist $item): array
    {
        return DB::transaction(function () use ($user, $item): array {
            $newCompleted = ! $item->is_completed;
            $item->update([
                'is_completed' => $newCompleted,
                'completed_at' => $newCompleted ? now() : null,
            ]);

            $task = $item->task()->firstOrFail();
            $total = $task->checklists()->count();
            $completed = $task->checklists()->where('is_completed', true)->count();
            $allCompleted = $total > 0 && $completed === $total;

            $autoCompletedParent = false;
            $suggestCompleteParent = false;

            if ($allCompleted && $task->status !== TaskStatus::Completed) {
                $setting = $user->getOrCreateSetting();
                if ($setting->auto_complete_parent) {
                    $result = $this->taskService->complete($user, $task, true);
                    $autoCompletedParent = ! $result['requires_confirmation'];
                } else {
                    $suggestCompleteParent = true;
                }
            }

            return [
                'item' => $item->fresh(),
                'all_completed' => $allCompleted,
                'suggest_complete_parent' => $suggestCompleteParent,
                'auto_completed_parent' => $autoCompletedParent,
            ];
        });
    }

    /**
     * @param  list<int>  $orderedIds
     */
    public function reorder(Task $task, array $orderedIds): void
    {
        DB::transaction(function () use ($task, $orderedIds): void {
            foreach (array_values($orderedIds) as $index => $itemId) {
                $task->checklists()
                    ->whereKey($itemId)
                    ->update(['sort_order' => $index]);
            }
        });
    }

    public function delete(TaskChecklist $item): void
    {
        $item->delete();
    }

    /**
     * Chuyển một checklist item thành subtask độc lập thuộc task cha.
     */
    public function convertToSubtask(User $user, TaskChecklist $item): Task
    {
        return DB::transaction(function () use ($user, $item): Task {
            $parentTask = $item->task()->firstOrFail();

            $subtask = $this->taskService->create($user, [
                'title' => $item->content,
                'note' => $item->note,
                'parent_id' => $parentTask->id,
                'project_id' => $parentTask->project_id,
                'priority' => $parentTask->priority->value,
                'status' => $item->is_completed ? TaskStatus::Completed->value : TaskStatus::Pending->value,
            ]);

            $item->delete();

            return $subtask;
        });
    }
}
