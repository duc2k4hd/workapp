<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'project_id',
        'goal_id',
        'parent_id',
        'recurring_rule_id',
        'occurrence_key',
        'title',
        'description',
        'note',
        'status',
        'priority',
        'scheduled_date',
        'original_scheduled_date',
        'scheduled_start_time',
        'scheduled_end_time',
        'deadline',
        'estimated_minutes',
        'actual_minutes',
        'started_at',
        'completed_at',
        'archived_at',
        'auto_rollover',
        'rollover_count',
        'is_pinned',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'scheduled_date' => 'date',
            'original_scheduled_date' => 'date',
            'deadline' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
            'estimated_minutes' => 'integer',
            'actual_minutes' => 'integer',
            'auto_rollover' => 'boolean',
            'rollover_count' => 'integer',
            'is_pinned' => 'boolean',
            'sort_order' => 'integer',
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
     * @return BelongsTo<RecurringRule, $this>
     */
    public function recurringRule(): BelongsTo
    {
        return $this->belongsTo(RecurringRule::class);
    }

    /**
     * @return HasMany<TaskRollover, $this>
     */
    public function rollovers(): HasMany
    {
        return $this->hasMany(TaskRollover::class)->orderByDesc('to_date')->orderByDesc('id');
    }

    /**
     * @return HasMany<TaskReminder, $this>
     */
    public function reminders(): HasMany
    {
        return $this->hasMany(TaskReminder::class)->orderBy('remind_at');
    }

    /**
     * @return MorphMany<TaskAttachment, $this>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(TaskAttachment::class, 'attachable')->latest();
    }

    /**
     * @return HasMany<TimeEntry, $this>
     */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class)->latest('started_at');
    }

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class)->latest();
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<TaskChecklist, $this>
     */
    public function checklists(): HasMany
    {
        return $this->hasMany(TaskChecklist::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'task_tags');
    }

    /**
     * @return HasMany<TaskActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(TaskActivity::class)->latest('created_at')->latest('id');
    }

    /**
     * @return HasMany<DailyPlanTask, $this>
     */
    public function dailyPlanItems(): HasMany
    {
        return $this->hasMany(DailyPlanTask::class);
    }

    /**
     * @return HasMany<WeeklyPlanTask, $this>
     */
    public function weeklyPlanItems(): HasMany
    {
        return $this->hasMany(WeeklyPlanTask::class);
    }

    /**
     * @return HasMany<MonthlyPlanTask, $this>
     */
    public function monthlyPlanItems(): HasMany
    {
        return $this->hasMany(MonthlyPlanTask::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeInbox(Builder $query): Builder
    {
        return $query->whereNull('scheduled_date')->whereNull('archived_at');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereNotNull('deadline')
            ->where('deadline', '<', now())
            ->whereNotIn('status', [TaskStatus::Completed->value, TaskStatus::Cancelled->value])
            ->whereNull('archived_at');
    }

    public function isOverdue(): bool
    {
        if ($this->deadline === null || $this->status->isTerminal()) {
            return false;
        }

        return $this->deadline->isPast();
    }

    /**
     * Kiểm tra việc gán parent_id mới có tạo vòng lặp quan hệ cha-con hay không.
     */
    public function wouldCreateCycle(?int $candidateParentId): bool
    {
        if ($candidateParentId === null) {
            return false;
        }

        if ($this->exists && $candidateParentId === $this->id) {
            return true;
        }

        $visited = $this->exists ? [$this->id => true] : [];
        $currentId = $candidateParentId;

        while ($currentId !== null) {
            if (isset($visited[$currentId])) {
                return true;
            }
            $visited[$currentId] = true;

            $parent = self::withTrashed()
                ->select(['id', 'parent_id'])
                ->find($currentId);

            if ($parent === null) {
                break;
            }

            $currentId = $parent->parent_id;
        }

        return false;
    }
}
