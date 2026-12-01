<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Task;
use App\Models\TaskActivity;
use Illuminate\Database\Eloquent\Model;

class ActivityLogService
{
    /**
     * Ghi nhận lịch sử hoạt động cho công việc hoặc thực thể liên quan.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        int $userId,
        Model $subject,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        string $actorType = 'user',
        ?int $taskId = null,
    ): TaskActivity {
        $resolvedTaskId = $taskId ?? ($subject instanceof Task ? $subject->id : null);

        return TaskActivity::query()->create([
            'user_id' => $userId,
            'task_id' => $resolvedTaskId,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'actor_type' => $actorType,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'created_at' => now(),
        ]);
    }
}
