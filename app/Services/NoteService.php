<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class NoteService
{
    public function __construct(
        private readonly TaskService $taskService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Note
    {
        return Note::query()->create([
            'user_id' => $user->id,
            'project_id' => $data['project_id'] ?? null,
            'task_id' => $data['task_id'] ?? null,
            'note_date' => $data['note_date'] ?? null,
            'title' => isset($data['title']) ? trim((string) $data['title']) : null,
            'content' => (string) $data['content'],
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Note $note, array $data): Note
    {
        $updates = [];
        foreach (['title', 'content', 'note_date', 'project_id', 'task_id', 'is_pinned'] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = $data[$field];
            }
        }

        if ($updates !== []) {
            $note->update($updates);
        }

        return $note->fresh();
    }

    public function convertToTask(User $user, Note $note): Task
    {
        return DB::transaction(function () use ($user, $note): Task {
            $title = $note->title ?: mb_substr(trim((string) strtok($note->content, "\n")), 0, 120);
            if ($title === '') {
                $title = 'Công việc từ ghi chú #'.$note->id;
            }

            $task = $this->taskService->create($user, [
                'title' => $title,
                'description' => $note->content,
                'project_id' => $note->project_id,
                'scheduled_date' => $note->note_date?->toDateString(),
            ]);

            $note->update(['task_id' => $task->id]);

            return $task;
        });
    }
}
