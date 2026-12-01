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
        User::query()->chunkById(50, function ($users) use ($dispatcher, $nowApp, $force, &$sent): void {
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
