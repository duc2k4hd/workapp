<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Goal;
use App\Models\Note;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskChecklist;
use App\Models\User;
use App\Support\DateTimeHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SearchService
{
    /**
     * Tìm kiếm toàn hệ thống phía server (không tải toàn bộ DB về frontend).
     *
     * @return array<string, mixed>
     */
    public function search(User $user, string $rawQuery, int $limitPerGroup = 10): array
    {
        $trimmed = trim($rawQuery);
        if ($trimmed === '') {
            return [
                'query' => '',
                'tasks' => [],
                'projects' => [],
                'goals' => [],
                'notes' => [],
            ];
        }

        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $trimmed);
        $pattern = "%{$escaped}%";

        // Tách lookup ID từ checklist & tag ra khỏi OR để tránh N correlated subqueries trên bảng tasks lớn.
        $checklistMatchedTaskIds = TaskChecklist::query()
            ->whereHas('task', fn (Builder $tq): Builder => $tq->where('user_id', $user->id))
            ->whereRaw("content LIKE ? ESCAPE '!'", [$pattern])
            ->limit(50)
            ->pluck('task_id')
            ->all();

        $tagMatchedTaskIds = DB::table('task_tags')
            ->join('tags', 'tags.id', '=', 'task_tags.tag_id')
            ->where('tags.user_id', $user->id)
            ->whereRaw("tags.name LIKE ? ESCAPE '!'", [$pattern])
            ->limit(50)
            ->pluck('task_tags.task_id')
            ->all();

        $extraTaskIds = array_values(array_unique(array_merge($checklistMatchedTaskIds, $tagMatchedTaskIds)));

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->where(function (Builder $q) use ($pattern, $extraTaskIds): void {
                $q->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("note LIKE ? ESCAPE '!'", [$pattern]);

                if ($extraTaskIds !== []) {
                    $q->orWhereIn('id', $extraTaskIds);
                }
            })
            ->with('project:id,name,color')
            ->orderByDesc('updated_at')
            ->limit($limitPerGroup)
            ->get(['id', 'title', 'status', 'priority', 'project_id', 'scheduled_date']);

        $projects = Project::query()
            ->where('user_id', $user->id)
            ->where(function (Builder $q) use ($pattern): void {
                $q->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->limit(6)
            ->get(['id', 'name', 'color', 'status']);

        $goals = Goal::query()
            ->where('user_id', $user->id)
            ->where(function (Builder $q) use ($pattern): void {
                $q->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->limit(6)
            ->get(['id', 'title', 'horizon', 'status']);

        $notes = Note::query()
            ->where('user_id', $user->id)
            ->where(function (Builder $q) use ($pattern): void {
                $q->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("content LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get(['id', 'title', 'content', 'note_date']);

        return [
            'query' => $trimmed,
            'tasks' => $tasks->map(fn (Task $t): array => [
                'id' => $t->id,
                'title' => $t->title,
                'status_label' => $t->status->label(),
                'priority' => $t->priority->value,
                'project_name' => $t->project?->name,
                'scheduled_date_formatted' => DateTimeHelper::formatDate($t->scheduled_date),
                'url' => route('tasks.index', ['q' => $trimmed]),
            ])->all(),
            'projects' => $projects->map(fn (Project $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'status_label' => $p->status->label(),
                'url' => route('projects.show', $p),
            ])->all(),
            'goals' => $goals->map(fn (Goal $g): array => [
                'id' => $g->id,
                'title' => $g->title,
                'horizon_label' => $g->horizon->label(),
                'url' => route('goals.show', $g),
            ])->all(),
            'notes' => $notes->map(fn (Note $n): array => [
                'id' => $n->id,
                'title' => $n->title ?: 'Ghi chú '.(DateTimeHelper::formatDate($n->note_date) ?? '#'.$n->id),
                'excerpt' => mb_substr(strip_tags($n->content), 0, 90),
                'url' => route('notes.index', ['q' => $trimmed]),
            ])->all(),
        ];
    }
}
