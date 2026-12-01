<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DailyPlanTaskSource;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyPlanTask extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'daily_plan_id',
        'task_id',
        'source',
        'is_top_priority',
        'is_unplanned',
        'sort_order',
        'end_of_day_status',
        'completed_at_in_plan',
        'rolled_over_to_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => DailyPlanTaskSource::class,
            'is_top_priority' => 'boolean',
            'is_unplanned' => 'boolean',
            'sort_order' => 'integer',
            'completed_at_in_plan' => 'datetime',
            'rolled_over_to_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<DailyPlan, $this>
     */
    public function dailyPlan(): BelongsTo
    {
        return $this->belongsTo(DailyPlan::class);
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Trạng thái hiệu lực của task trong kế hoạch ngày (ưu tiên snapshot nếu đã chốt/rollover).
     */
    public function effectiveStatusValue(): string
    {
        if ($this->end_of_day_status !== null) {
            return $this->end_of_day_status;
        }

        if ($this->task !== null) {
            return $this->task->status->value;
        }

        return TaskStatus::Pending->value;
    }
}
