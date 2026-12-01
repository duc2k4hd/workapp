<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WeeklyPlan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'week_start_date',
        'week_end_date',
        'main_goal',
        'note',
        'status',
        'closing_summary',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'week_start_date' => 'date',
            'week_end_date' => 'date',
            'status' => PlanStatus::class,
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
     * @return HasMany<WeeklyPlanTask, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(WeeklyPlanTask::class)->orderBy('sort_order')->orderBy('id');
    }
}
