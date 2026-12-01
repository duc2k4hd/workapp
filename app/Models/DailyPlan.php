<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlanStatus;
use Database\Factories\DailyPlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyPlan extends Model
{
    /** @use HasFactory<DailyPlanFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'planned_date',
        'main_goal',
        'note',
        'status',
        'confirmed_at',
        'closed_at',
        'closing_summary',
        'self_rating',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_date' => 'date',
            'status' => PlanStatus::class,
            'confirmed_at' => 'datetime',
            'closed_at' => 'datetime',
            'self_rating' => 'integer',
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
     * @return HasMany<DailyPlanTask, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(DailyPlanTask::class)->orderByDesc('is_top_priority')->orderBy('sort_order')->orderBy('id');
    }

    public function isConfirmed(): bool
    {
        return $this->status === PlanStatus::Confirmed;
    }

    public function isClosed(): bool
    {
        return $this->status === PlanStatus::Closed;
    }

    public function isRestDay(): bool
    {
        return $this->status === PlanStatus::RestDay;
    }
}
