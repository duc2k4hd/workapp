<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchedulerRun extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'command_name',
        'run_key',
        'status',
        'processed_count',
        'skipped_count',
        'failed_count',
        'duration_ms',
        'meta',
        'started_at',
        'finished_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'processed_count' => 'integer',
            'skipped_count' => 'integer',
            'failed_count' => 'integer',
            'duration_ms' => 'integer',
            'meta' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }
}
