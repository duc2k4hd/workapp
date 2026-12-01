<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'deadline_reminder_enabled',
        'deadline_reminder_minutes_before',
        'overdue_reminder_enabled',
        'repeated_rollover_alert_enabled',
        'weekly_report_enabled',
        'monthly_report_enabled',
        'weekly_plan_reminder_enabled',
        'monthly_plan_reminder_enabled',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline_reminder_enabled' => 'boolean',
            'deadline_reminder_minutes_before' => 'integer',
            'overdue_reminder_enabled' => 'boolean',
            'repeated_rollover_alert_enabled' => 'boolean',
            'weekly_report_enabled' => 'boolean',
            'monthly_report_enabled' => 'boolean',
            'weekly_plan_reminder_enabled' => 'boolean',
            'monthly_plan_reminder_enabled' => 'boolean',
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
     * @return array<string, mixed>
     */
    public static function defaultAttributes(): array
    {
        return [
            'deadline_reminder_enabled' => true,
            'deadline_reminder_minutes_before' => 60,
            'overdue_reminder_enabled' => true,
            'repeated_rollover_alert_enabled' => true,
            'weekly_report_enabled' => true,
            'monthly_report_enabled' => true,
            'weekly_plan_reminder_enabled' => false,
            'monthly_plan_reminder_enabled' => false,
        ];
    }
}
