<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyPlan extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'year',
        'month',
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
            'year' => 'integer',
            'month' => 'integer',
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
     * @return HasMany<MonthlyPlanTask, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MonthlyPlanTask::class)->orderBy('target_week_number')->orderBy('sort_order')->orderBy('id');
    }
}
