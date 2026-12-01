<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeEntry extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'task_id',
        'mode',
        'started_at',
        'paused_at',
        'ended_at',
        'accumulated_seconds',
        'duration_seconds',
        'pomodoro_minutes',
        'note',
        'is_manual_edited',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'paused_at' => 'datetime',
            'ended_at' => 'datetime',
            'accumulated_seconds' => 'integer',
            'duration_seconds' => 'integer',
            'pomodoro_minutes' => 'integer',
            'is_manual_edited' => 'boolean',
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
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function isRunning(): bool
    {
        return $this->ended_at === null && $this->paused_at === null;
    }

    public function isPaused(): bool
    {
        return $this->ended_at === null && $this->paused_at !== null;
    }

    public function liveElapsedSeconds(): int
    {
        if ($this->ended_at !== null) {
            return $this->duration_seconds;
        }

        if ($this->paused_at !== null) {
            return $this->accumulated_seconds;
        }

        return $this->accumulated_seconds + max(0, (int) $this->started_at->diffInSeconds(now()));
    }
}
