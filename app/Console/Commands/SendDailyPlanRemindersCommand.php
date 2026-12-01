<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NotificationDispatcher;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendDailyPlanRemindersCommand extends Command
{
    protected $signature = 'workapp:send-daily-plan-reminders
                            {--date= : Ngày thực hiện (Y-m-d H:i hoặc Y-m-d)}
                            {--force : Bỏ qua kiểm tra giờ cấu hình}';

    protected $description = 'Gửi email nhắc chưa xác nhận kế hoạch ngày theo cấu hình giờ nhắc của người dùng';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $tz = DateTimeHelper::appTimezone();
        $dateOption = $this->option('date');
        $nowApp = $dateOption ? CarbonImmutable::parse((string) $dateOption, $tz) : DateTimeHelper::nowInApp();
        $force = (bool) $this->option('force');

        $sent = 0;
        $currentHm = $nowApp->format('H:i');
        $defaultTime = (string) config('workapp.notifications.daily_plan_reminder_time', '08:00');

        $usersQuery = User::query()->with('setting');
        if (! $force) {
            $usersQuery->where(function ($q) use ($currentHm, $defaultTime): void {
                $q->whereHas('setting', function ($sq) use ($currentHm): void {
                    $sq->where('email_notifications_enabled', true)
                        ->where('daily_plan_reminder_enabled', true)
                        ->where('daily_plan_reminder_time', '<=', $currentHm);
                });
                if ($currentHm >= $defaultTime) {
                    $q->orWhereDoesntHave('setting');
                }
            });
        }

        $usersQuery->orderBy('id')->chunkById(50, function ($users) use ($dispatcher, $nowApp, $force, &$sent): void {
            foreach ($users as $user) {
                if ($dispatcher->sendDailyPlanReminderForUser($user, $nowApp, $force)) {
                    $sent++;
                }
            }
        });

        $this->info("Đã đưa {$sent} thông báo nhắc kế hoạch ngày vào hàng đợi.");

        return self::SUCCESS;
    }
}
