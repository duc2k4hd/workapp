<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlanStatus;
use App\Enums\TaskStatus;
use App\Jobs\SendNotificationDeliveryJob;
use App\Models\NotificationDelivery;
use App\Models\Task;
use App\Models\TaskReminder;
use App\Models\User;
use App\Notifications\WorkAppNotification;
use App\Support\AppUrl;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NotificationDispatcher
{
    public function __construct(
        private readonly DailyPlanService $dailyPlanService,
        private readonly WeeklyPlanService $weeklyPlanService,
        private readonly MonthlyPlanService $monthlyPlanService,
    ) {}

    /**
     * Ghi delivery log (idempotent theo idempotency_key) và chỉ dispatch job sau khi DB commit thành công.
     *
     * @param  array<string, mixed>  $payloadMeta
     */
    public function enqueueEmail(
        User $user,
        string $type,
        string $idempotencyKey,
        array $payloadMeta,
        ?WorkAppNotification $inAppNotification = null,
    ): ?NotificationDelivery {
        $setting = $user->getOrCreateSetting();
        if (! $setting->email_notifications_enabled && $type !== 'test_email') {
            if ($inAppNotification !== null) {
                $user->notify($inAppNotification);
                Cache::forget("workapp:unread_notifications:{$user->id}");
            }

            return null;
        }

        return DB::transaction(function () use ($user, $type, $idempotencyKey, $payloadMeta, $inAppNotification): ?NotificationDelivery {
            $existing = NotificationDelivery::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return null;
            }

            try {
                $delivery = NotificationDelivery::query()->create([
                    'user_id' => $user->id,
                    'type' => $type,
                    'idempotency_key' => $idempotencyKey,
                    'channel' => 'email',
                    'recipient' => $user->effectiveNotificationEmail(),
                    'status' => 'pending',
                    'attempts' => 0,
                    'payload_meta' => $payloadMeta,
                ]);
            } catch (UniqueConstraintViolationException) {
                return null;
            }

            if ($inAppNotification !== null) {
                $user->notify($inAppNotification);
                Cache::forget("workapp:unread_notifications:{$user->id}");
            }

            DB::afterCommit(static function () use ($delivery): void {
                SendNotificationDeliveryJob::dispatch($delivery->id);
            });

            return $delivery;
        });
    }

    /**
     * Gửi lại thủ công có kiểm soát cho delivery failed/unknown.
     */
    public function resendDelivery(NotificationDelivery $delivery): bool
    {
        if (! in_array($delivery->status, ['failed', 'unknown', 'pending'], true)) {
            return false;
        }

        $delivery->update(['status' => 'pending']);

        DB::afterCommit(static function () use ($delivery): void {
            SendNotificationDeliveryJob::dispatch($delivery->id);
        });

        return true;
    }

    /**
     * Nhắc chưa xác nhận kế hoạch ngày (mặc định 08:00).
     */
    public function sendDailyPlanReminderForUser(User $user, CarbonImmutable $todayApp, bool $ignoreClock = false): bool
    {
        $setting = $user->getOrCreateSetting();
        if (! $setting->email_notifications_enabled || ! $setting->daily_plan_reminder_enabled) {
            return false;
        }

        if (! $ignoreClock && $todayApp->format('H:i') < $setting->daily_plan_reminder_time) {
            return false;
        }

        $dateStr = $todayApp->toDateString();
        $plan = $this->dailyPlanService->findByDate($user, $dateStr);

        if ($plan !== null && in_array($plan->status, [PlanStatus::Confirmed, PlanStatus::Closed, PlanStatus::RestDay], true)) {
            return false;
        }

        $backlogTasks = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
            ->where(function ($q) use ($dateStr): void {
                DateTimeHelper::whereDateBound($q, 'scheduled_date', '<=', $dateStr)
                    ->orWhereNotNull('deadline');
            })
            ->orderByRaw("CASE priority WHEN 'P1' THEN 1 WHEN 'P2' THEN 2 WHEN 'P3' THEN 3 ELSE 4 END")
            ->orderBy('deadline')
            ->limit(10)
            ->get(['id', 'title', 'priority', 'deadline']);

        $dateFormatted = DateTimeHelper::formatDate($todayApp) ?? $dateStr;
        $statusLabel = $plan === null ? 'Chưa lập kế hoạch' : 'Bản nháp (chưa xác nhận)';
        $actionUrl = AppUrl::to("/daily-plan?date={$dateStr}");

        $payload = [
            'date' => $dateStr,
            'date_formatted' => $dateFormatted,
            'plan_status_label' => $statusLabel,
            'backlog_count' => $backlogTasks->count(),
            'attention_tasks' => $backlogTasks->map(fn (Task $t): array => [
                'id' => $t->id,
                'title' => $t->title,
                'priority' => $t->priority->value,
                'deadline_formatted' => DateTimeHelper::formatDateTime($t->deadline),
            ])->values()->all(),
            'action_url' => $actionUrl,
        ];

        $delivery = $this->enqueueEmail(
            $user,
            'daily_plan_reminder',
            "daily_plan_reminder:{$user->id}:{$dateStr}",
            $payload,
            new WorkAppNotification(
                'daily_plan_reminder',
                "Chưa xác nhận kế hoạch ngày {$dateFormatted}",
                "Trạng thái hiện tại: {$statusLabel}. Có {$backlogTasks->count()} công việc cần chú ý.",
                "/daily-plan?date={$dateStr}",
            )
        );

        return $delivery !== null;
    }

    /**
     * Nhắc tổng hợp việc chưa hoàn thành cuối ngày (mặc định 22:00). Không thực hiện rollover tại đây.
     */
    public function sendDailyIncompleteReportForUser(User $user, CarbonImmutable $todayApp, bool $ignoreClock = false): bool
    {
        $setting = $user->getOrCreateSetting();
        if (! $setting->email_notifications_enabled || ! $setting->daily_incomplete_report_enabled) {
            return false;
        }

        if (! $ignoreClock && $todayApp->format('H:i') < $setting->daily_incomplete_report_time) {
            return false;
        }

        $dateStr = $todayApp->toDateString();
        $plan = $this->dailyPlanService->findByDate($user, $dateStr);

        if ($plan !== null && $plan->isRestDay()) {
            return false;
        }

        $todayTasksQuery = Task::query()
            ->where('user_id', $user->id)
            ->notArchived();
        DateTimeHelper::whereDateEquals($todayTasksQuery, 'scheduled_date', $dateStr);

        $todayTasks = $todayTasksQuery
            ->withCount([
                'checklists as remaining_checklists' => fn ($q) => $q->where('is_completed', false),
            ])
            ->get(['id', 'title', 'status', 'priority', 'deadline']);

        // Gộp thêm các task trong daily_plan nếu có mà chưa trùng ID
        if ($plan !== null) {
            $planTasks = $plan->items->pluck('task')->filter()->where('archived_at', null);
            $todayTasks = $todayTasks->merge($planTasks)->unique('id')->values();
        }

        $incompleteTasks = $todayTasks->whereIn('status', [
            TaskStatus::Pending,
            TaskStatus::InProgress,
            TaskStatus::OnHold,
        ])->values();

        if ($incompleteTasks->isEmpty()) {
            return false;
        }

        $completedCount = $todayTasks->where('status', TaskStatus::Completed)->count();
        $validTotal = $completedCount + $incompleteTasks->count();
        $rate = $validTotal > 0 ? round(($completedCount / $validTotal) * 100, 1) : null;
        $dateFormatted = DateTimeHelper::formatDate($todayApp) ?? $dateStr;
        $actionUrl = AppUrl::to("/daily-plan?date={$dateStr}");

        $payload = [
            'date' => $dateStr,
            'date_formatted' => $dateFormatted,
            'total_count' => $todayTasks->count(),
            'completed_count' => $completedCount,
            'incomplete_count' => $incompleteTasks->count(),
            'completion_rate' => $rate,
            'tasks' => $incompleteTasks->map(fn (Task $t): array => [
                'id' => $t->id,
                'title' => $t->title,
                'status_label' => $t->status->label(),
                'priority' => $t->priority->value,
                'deadline_formatted' => DateTimeHelper::formatDateTime($t->deadline),
                'rollover_count' => $t->rollover_count,
                'remaining_checklists' => (int) ($t->remaining_checklists ?? $t->checklists()->where('is_completed', false)->count()),
            ])->all(),
            'action_url' => $actionUrl,
        ];

        $delivery = $this->enqueueEmail(
            $user,
            'daily_incomplete_report',
            "daily_incomplete_report:{$user->id}:{$dateStr}",
            $payload,
            new WorkAppNotification(
                'daily_incomplete_report',
                "Còn {$incompleteTasks->count()} việc chưa xong ngày {$dateFormatted}",
                "Đã hoàn thành {$completedCount}/{$validTotal} công việc.",
                "/daily-plan?date={$dateStr}",
            )
        );

        return $delivery !== null;
    }

    /**
     * Xử lý reminder đến hạn, deadline sắp đến, quá hạn và trì hoãn nhiều lần.
     *
     * @return array{processed: int}
     */
    public function processTaskAlerts(CarbonImmutable $nowApp): array
    {
        $nowUtc = $nowApp->setTimezone('UTC');
        $processed = 0;

        // 1. Custom task reminders
        TaskReminder::query()
            ->where('status', 'pending')
            ->where('remind_at', '<=', $nowUtc)
            ->with(['user', 'task'])
            ->chunkById(100, function ($reminders) use (&$processed): void {
                foreach ($reminders as $reminder) {
                    if ($reminder->task === null || $reminder->task->trashed() || $reminder->task->status->isTerminal()) {
                        $reminder->update(['status' => 'cancelled']);

                        continue;
                    }

                    $task = $reminder->task;
                    $user = $reminder->user;
                    $appNotification = new WorkAppNotification(
                        'task_reminder',
                        "Nhắc công việc: {$task->title}",
                        'Đã đến giờ nhắc thực hiện công việc.',
                        '/tasks?scope=today',
                    );

                    if ($reminder->channel === 'app') {
                        $user->notify($appNotification);
                    } else {
                        $this->enqueueEmail(
                            $user,
                            'task_reminder',
                            "task_reminder:{$reminder->id}",
                            [
                                'subject' => "[Work App] Nhắc việc: {$task->title}",
                                'heading' => $task->title,
                                'message' => 'Đây là nhắc nhở bạn đã thiết lập cho công việc này.',
                                'action_url' => AppUrl::to('/tasks?scope=today'),
                                'action_label' => 'Mở công việc',
                            ],
                            $reminder->channel === 'both' ? $appNotification : null,
                        );
                    }

                    $reminder->update([
                        'status' => 'sent',
                        'sent_at' => now(),
                    ]);
                    $processed++;
                }
            });

        // 2. Deadline sắp đến & công việc quá hạn & trì hoãn nhiều lần
        $todayStr = $nowApp->toDateString();
        User::query()->chunkById(50, function ($users) use ($nowUtc, $todayStr, &$processed): void {
            foreach ($users as $user) {
                $prefs = $user->getOrCreateNotificationPreference();

                if ($prefs->deadline_reminder_enabled) {
                    $windowEnd = $nowUtc->addMinutes($prefs->deadline_reminder_minutes_before);
                    $upcoming = Task::query()
                        ->where('user_id', $user->id)
                        ->notArchived()
                        ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
                        ->whereNotNull('deadline')
                        ->whereBetween('deadline', [$nowUtc, $windowEnd])
                        ->get();

                    foreach ($upcoming as $task) {
                        $res = $this->enqueueEmail(
                            $user,
                            'deadline_upcoming',
                            "deadline_upcoming:{$task->id}:{$task->deadline?->format('YmdHi')}",
                            [
                                'subject' => "[Work App] Sắp đến hạn: {$task->title}",
                                'heading' => "Công việc sắp đến deadline: {$task->title}",
                                'message' => 'Hạn chót: '.(DateTimeHelper::formatDateTime($task->deadline) ?? ''),
                                'action_url' => AppUrl::to('/tasks?scope=today'),
                                'action_label' => 'Xem công việc',
                            ],
                            new WorkAppNotification(
                                'deadline_upcoming',
                                "Sắp đến deadline: {$task->title}",
                                'Hạn chót: '.(DateTimeHelper::formatDateTime($task->deadline) ?? ''),
                                '/tasks?scope=today',
                            )
                        );
                        if ($res !== null) {
                            $processed++;
                        }
                    }
                }

                if ($prefs->overdue_reminder_enabled) {
                    $overdue = Task::query()
                        ->where('user_id', $user->id)
                        ->overdue()
                        ->limit(10)
                        ->get();

                    if ($overdue->isNotEmpty()) {
                        $res = $this->enqueueEmail(
                            $user,
                            'overdue_summary',
                            "overdue_summary:{$user->id}:{$todayStr}",
                            [
                                'subject' => "[Work App] Có {$overdue->count()} công việc đang quá hạn",
                                'heading' => 'Công việc quá hạn cần xử lý',
                                'message' => "Bạn đang có {$overdue->count()} công việc đã vượt quá deadline.",
                                'items' => $overdue->map(fn (Task $t): string => "{$t->title} (Hạn: ".(DateTimeHelper::formatDateTime($t->deadline) ?? '').')')->all(),
                                'action_url' => AppUrl::to('/tasks?scope=overdue'),
                                'action_label' => 'Xem việc quá hạn',
                            ],
                            new WorkAppNotification(
                                'overdue_summary',
                                "Có {$overdue->count()} công việc quá hạn",
                                'Vui lòng kiểm tra và sắp xếp lại hạn xử lý.',
                                '/tasks?scope=overdue',
                            )
                        );
                        if ($res !== null) {
                            $processed++;
                        }
                    }
                }

                if ($prefs->repeated_rollover_alert_enabled) {
                    $threshold = (int) config('workapp.notifications.repeated_rollover_threshold', 3);
                    $delayed = Task::query()
                        ->where('user_id', $user->id)
                        ->notArchived()
                        ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
                        ->where('rollover_count', '>=', $threshold)
                        ->limit(10)
                        ->get();

                    if ($delayed->isNotEmpty()) {
                        $res = $this->enqueueEmail(
                            $user,
                            'repeated_rollover',
                            "repeated_rollover:{$user->id}:{$todayStr}",
                            [
                                'subject' => '[Work App] Phát hiện công việc bị trì hoãn nhiều lần',
                                'heading' => 'Công việc bị chuyển ngày nhiều lần',
                                'message' => "Các công việc sau đã bị trì hoãn từ {$threshold} lần trở lên:",
                                'items' => $delayed->map(fn (Task $t): string => "{$t->title} ({$t->rollover_count} lần)")->all(),
                                'action_url' => AppUrl::to('/tasks?rollover_only=1'),
                                'action_label' => 'Kiểm tra ngay',
                            ],
                            new WorkAppNotification(
                                'repeated_rollover',
                                "Có {$delayed->count()} việc trì hoãn nhiều lần",
                                'Hãy cân nhắc chia nhỏ hoặc điều chỉnh lại kế hoạch.',
                                '/tasks?rollover_only=1',
                            )
                        );
                        if ($res !== null) {
                            $processed++;
                        }
                    }
                }
            }
        });

        return ['processed' => $processed];
    }

    public function sendWeeklyReportForUser(User $user, CarbonImmutable $todayApp): bool
    {
        $prefs = $user->getOrCreateNotificationPreference();
        $setting = $user->getOrCreateSetting();

        if (! $setting->email_notifications_enabled || ! $prefs->weekly_report_enabled) {
            return false;
        }

        $weekStart = $this->weeklyPlanService->normalizeWeekStart($todayApp->toDateString());
        $plan = $this->weeklyPlanService->findByDate($user, $weekStart->toDateString());
        $stats = $this->weeklyPlanService->computeStats($user, $weekStart, $plan);

        $periodLabel = "Tuần {$weekStart->isoWeek()} ({$weekStart->format('d/m/Y')} – {$weekStart->addDays(6)->format('d/m/Y')})";
        $payload = array_merge($stats, [
            'title' => 'Tổng kết hiệu suất tuần',
            'period_label' => $periodLabel,
            'action_url' => AppUrl::to('/weekly-plan?date='.$weekStart->toDateString()),
        ]);

        return $this->enqueueEmail(
            $user,
            'weekly_summary',
            "weekly_summary:{$user->id}:{$weekStart->toDateString()}",
            $payload,
            new WorkAppNotification(
                'weekly_summary',
                "Báo cáo {$periodLabel}",
                "Hoàn thành {$stats['completed_count']}/{$stats['valid_total']} công việc.",
                '/weekly-plan?date='.$weekStart->toDateString(),
            )
        ) !== null;
    }

    public function sendMonthlyReportForUser(User $user, int $year, int $month): bool
    {
        $prefs = $user->getOrCreateNotificationPreference();
        $setting = $user->getOrCreateSetting();

        if (! $setting->email_notifications_enabled || ! $prefs->monthly_report_enabled) {
            return false;
        }

        $plan = $this->monthlyPlanService->findByYearMonth($user, $year, $month);
        $stats = $this->monthlyPlanService->computeStats($user, $year, $month, $plan);
        $ym = sprintf('%02d/%d', $month, $year);

        $payload = array_merge($stats, [
            'title' => "Tổng kết hiệu suất tháng {$ym}",
            'period_label' => "Tháng {$ym}",
            'action_url' => AppUrl::to("/monthly-plan?year={$year}&month={$month}"),
        ]);

        return $this->enqueueEmail(
            $user,
            'monthly_summary',
            "monthly_summary:{$user->id}:{$year}-{$month}",
            $payload,
            new WorkAppNotification(
                'monthly_summary',
                "Báo cáo tháng {$ym}",
                "Hoàn thành {$stats['completed_count']}/{$stats['valid_total']} công việc.",
                "/monthly-plan?year={$year}&month={$month}",
            )
        ) !== null;
    }

    /**
     * Đối soát hàng đợi email: đẩy lại pending bị rơi và chuyển processing treo sang unknown.
     *
     * @return array{requeued_pending: int, marked_unknown: int}
     */
    public function reconcileDeliveries(): array
    {
        $requeued = 0;
        $markedUnknown = 0;

        NotificationDelivery::query()
            ->where('status', 'pending')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->chunkById(50, function ($deliveries) use (&$requeued): void {
                foreach ($deliveries as $delivery) {
                    SendNotificationDeliveryJob::dispatch($delivery->id);
                    $requeued++;
                }
            });

        NotificationDelivery::query()
            ->where('status', 'processing')
            ->where('updated_at', '<=', now()->subMinutes(15))
            ->chunkById(50, function ($deliveries) use (&$markedUnknown): void {
                foreach ($deliveries as $delivery) {
                    $delivery->update([
                        'status' => 'unknown',
                        'last_error' => 'Quá trình gửi bị gián đoạn trước khi xác nhận trạng thái hoàn tất.',
                    ]);
                    $markedUnknown++;
                }
            });

        return [
            'requeued_pending' => $requeued,
            'marked_unknown' => $markedUnknown,
        ];
    }

    public function sendTestEmail(User $user): ?NotificationDelivery
    {
        $key = "test_email:{$user->id}:".now()->format('YmdHis').':'.bin2hex(random_bytes(4));

        return $this->enqueueEmail(
            $user,
            'test_email',
            $key,
            [
                'subject' => '[Work App] Email kiểm tra cấu hình thông báo',
                'heading' => 'Kiểm tra kết nối gửi Email thành công',
                'message' => 'Nếu bạn nhận được email này, cấu hình Queue và Mail của Work App đang hoạt động bình thường.',
                'action_url' => AppUrl::to('/settings?tab=notifications'),
                'action_label' => 'Quay lại Cài đặt',
            ],
        );
    }
}
