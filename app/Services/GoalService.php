<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\GoalProgressMode;
use App\Enums\GoalStatus;
use App\Models\Goal;
use App\Models\GoalMilestone;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GoalService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Goal
    {
        return Goal::query()->create([
            'user_id' => $user->id,
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'reason' => $data['reason'] ?? null,
            'horizon' => $data['horizon'],
            'start_date' => $data['start_date'] ?? null,
            'deadline' => $data['deadline'] ?? null,
            'success_criteria' => $data['success_criteria'] ?? null,
            'progress_mode' => $data['progress_mode'],
            'target_value' => $data['progress_mode'] === GoalProgressMode::Metric->value
                ? ($data['target_value'] ?? null)
                : null,
            'current_value' => $data['progress_mode'] === GoalProgressMode::Metric->value
                ? ($data['current_value'] ?? 0)
                : 0,
            'unit' => $data['unit'] ?? null,
            'manual_progress' => $data['progress_mode'] === GoalProgressMode::Manual->value
                ? (int) ($data['manual_progress'] ?? 0)
                : 0,
            'status' => $data['status'] ?? GoalStatus::Active->value,
            'evaluation_note' => $data['evaluation_note'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Goal $goal, array $data): Goal
    {
        $updates = [];

        foreach ([
            'title', 'description', 'reason', 'horizon', 'start_date', 'deadline',
            'success_criteria', 'progress_mode', 'target_value', 'current_value',
            'unit', 'manual_progress', 'status', 'evaluation_note',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $updates[$field] = $field === 'title' ? trim((string) $data[$field]) : $data[$field];
            }
        }

        if ($updates !== []) {
            $goal->update($updates);
        }

        return $goal->fresh(['milestones', 'tasks']);
    }

    public function addMilestone(Goal $goal, string $title, ?string $targetDate = null): GoalMilestone
    {
        $maxSort = (int) ($goal->milestones()->max('sort_order') ?? -1);

        return $goal->milestones()->create([
            'title' => trim($title),
            'target_date' => $targetDate,
            'is_completed' => false,
            'sort_order' => $maxSort + 1,
        ]);
    }

    public function toggleMilestone(GoalMilestone $milestone): GoalMilestone
    {
        $next = ! $milestone->is_completed;
        $milestone->update([
            'is_completed' => $next,
            'completed_at' => $next ? now() : null,
        ]);

        return $milestone->fresh();
    }

    public function softDelete(Goal $goal): void
    {
        DB::transaction(function () use ($goal): void {
            $goal->delete();
        });
    }
}
