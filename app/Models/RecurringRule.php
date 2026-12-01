<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RecurringRule extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'project_id',
        'goal_id',
        'title',
        'description',
        'priority',
        'estimated_minutes',
        'frequency',
        'interval_value',
        'days_of_week',
        'day_of_month',
        'month_of_year',
        'month_end_policy',
        'start_date',
        'end_date',
        'max_occurrences',
        'generated_count',
        'skip_if_previous_incomplete',
        'is_paused',
        'auto_rollover',
        'last_generated_date',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TaskPriority::class,
            'frequency' => RecurrenceFrequency::class,
            'estimated_minutes' => 'integer',
            'interval_value' => 'integer',
            'days_of_week' => 'array',
            'day_of_month' => 'integer',
            'month_of_year' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'max_occurrences' => 'integer',
            'generated_count' => 'integer',
            'skip_if_previous_incomplete' => 'boolean',
            'is_paused' => 'boolean',
            'auto_rollover' => 'boolean',
            'last_generated_date' => 'date',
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
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<Goal, $this>
     */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderByDesc('scheduled_date');
    }
}
