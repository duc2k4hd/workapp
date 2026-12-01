<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSetting extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'default_task_status',
        'default_task_priority',
        'auto_rollover_enabled',
        'rollover_on_weekends',
        'working_days',
        'auto_complete_parent',
        'default_estimated_minutes',
        'week_start_day',
        'density_mode',
        'sidebar_collapsed',
        'default_view',
        'default_landing_route',
        'trash_retention_days',
        'email_notifications_enabled',
        'daily_plan_reminder_enabled',
        'daily_plan_reminder_time',
        'daily_incomplete_report_enabled',
        'daily_incomplete_report_time',
        'dashboard_widgets',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_task_status' => TaskStatus::class,
            'default_task_priority' => TaskPriority::class,
            'auto_rollover_enabled' => 'boolean',
            'rollover_on_weekends' => 'boolean',
            'working_days' => 'array',
            'auto_complete_parent' => 'boolean',
            'default_estimated_minutes' => 'integer',
            'week_start_day' => 'integer',
            'sidebar_collapsed' => 'boolean',
            'trash_retention_days' => 'integer',
            'email_notifications_enabled' => 'boolean',
            'daily_plan_reminder_enabled' => 'boolean',
            'daily_incomplete_report_enabled' => 'boolean',
            'dashboard_widgets' => 'array',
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
     * @return list<int>
     */
    public function effectiveWorkingDays(): array
    {
        return $this->working_days ?? [1, 2, 3, 4, 5];
    }

    /**
     * Tạo hoặc lấy cấu hình mặc định cho người dùng.
     *
     * @return array<string, mixed>
     */
    public static function defaultAttributes(): array
    {
        return [
            'default_task_status' => TaskStatus::Pending->value,
            'default_task_priority' => TaskPriority::P3->value,
            'auto_rollover_enabled' => true,
            'rollover_on_weekends' => (bool) config('workapp.rollover.on_weekends', true),
            'working_days' => [1, 2, 3, 4, 5],
            'auto_complete_parent' => false,
            'default_estimated_minutes' => 30,
            'week_start_day' => (int) config('workapp.week_start_day', 1),
            'density_mode' => 'comfortable',
            'sidebar_collapsed' => false,
            'default_view' => 'list',
            'default_landing_route' => 'dashboard',
            'trash_retention_days' => (int) config('workapp.trash_retention_days', 30),
            'email_notifications_enabled' => true,
            'daily_plan_reminder_enabled' => true,
            'daily_plan_reminder_time' => (string) config('workapp.notifications.daily_plan_reminder_time', '08:00'),
            'daily_incomplete_report_enabled' => true,
            'daily_incomplete_report_time' => (string) config('workapp.notifications.daily_incomplete_report_time', '22:00'),
        ];
    }
}
