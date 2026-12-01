<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GoalHorizon;
use App\Enums\GoalProgressMode;
use App\Enums\GoalStatus;
use App\Enums\TaskStatus;
use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Goal extends Model
{
    /** @use HasFactory<GoalFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'reason',
        'horizon',
        'start_date',
        'deadline',
        'success_criteria',
        'progress_mode',
        'target_value',
        'current_value',
        'unit',
        'manual_progress',
        'status',
        'evaluation_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'horizon' => GoalHorizon::class,
            'progress_mode' => GoalProgressMode::class,
            'status' => GoalStatus::class,
            'start_date' => 'date',
            'deadline' => 'date',
            'target_value' => 'decimal:2',
            'current_value' => 'decimal:2',
            'manual_progress' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<GoalMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(GoalMilestone::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Tính tiến độ dựa trên đúng 1 phương pháp đã chọn cho mục tiêu, không trộn lẫn công thức.
     */
    public function progressPercent(): float
    {
        return match ($this->progress_mode) {
            GoalProgressMode::Manual => (float) min(100, max(0, (int) $this->manual_progress)),
            GoalProgressMode::Metric => $this->computeMetricProgress(),
            GoalProgressMode::TaskCount => $this->computeTaskCountProgress(),
        };
    }

    private function computeMetricProgress(): float
    {
        $target = (float) ($this->target_value ?? 0);
        if ($target <= 0.0) {
            return 0.0;
        }

        $current = max(0.0, (float) ($this->current_value ?? 0));

        return min(100.0, round(($current / $target) * 100, 1));
    }

    private function computeTaskCountProgress(): float
    {
        if ($this->relationLoaded('tasks')) {
            $valid = $this->tasks->where('status', '!=', TaskStatus::Cancelled);
            $total = $valid->count();
            if ($total === 0) {
                return 0.0;
            }
            $completed = $valid->where('status', TaskStatus::Completed)->count();

            return round(($completed / $total) * 100, 1);
        }

        $total = $this->tasks()
            ->where('status', '!=', TaskStatus::Cancelled->value)
            ->count();

        if ($total === 0) {
            return 0.0;
        }

        $completed = $this->tasks()
            ->where('status', TaskStatus::Completed->value)
            ->count();

        return round(($completed / $total) * 100, 1);
    }
}
