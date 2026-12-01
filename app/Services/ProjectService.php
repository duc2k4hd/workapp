<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Project
    {
        $project = Project::query()->create([
            'user_id' => $user->id,
            'name' => trim((string) $data['name']),
            'description' => $data['description'] ?? null,
            'color' => $data['color'] ?? '#2563EB',
            'icon' => $data['icon'] ?? 'folder',
            'start_date' => $data['start_date'] ?? null,
            'target_end_date' => $data['target_end_date'] ?? null,
            'status' => $data['status'] ?? ProjectStatus::InProgress->value,
            'notes' => $data['notes'] ?? null,
        ]);

        Cache::forget("workapp:shell_projects:{$user->id}");

        return $project;
    }

    /**
     * Cập nhật dự án. Hoàn thành dự án không tự động đóng các công việc liên kết.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data): Project
    {
        $updates = [];

        foreach (['name', 'description', 'color', 'icon', 'start_date', 'target_end_date', 'status', 'notes'] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = $field === 'name' ? trim((string) $data[$field]) : $data[$field];
            }
        }

        if ($updates !== []) {
            $project->update($updates);
            Cache::forget("workapp:shell_projects:{$project->user_id}");
        }

        return $project->fresh();
    }

    public function archive(Project $project): Project
    {
        $project->update(['status' => ProjectStatus::Archived->value]);
        Cache::forget("workapp:shell_projects:{$project->user_id}");

        return $project->fresh();
    }

    /**
     * Xóa mềm dự án; các công việc đang liên kết giữ nguyên dữ liệu (không xóa lây).
     */
    public function softDelete(Project $project): void
    {
        DB::transaction(function () use ($project): void {
            $project->delete();
        });
        Cache::forget("workapp:shell_projects:{$project->user_id}");
    }

    public function restore(Project $project): Project
    {
        $project->restore();
        Cache::forget("workapp:shell_projects:{$project->user_id}");

        return $project->fresh();
    }
}
