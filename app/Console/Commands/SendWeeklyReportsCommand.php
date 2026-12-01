<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NotificationDispatcher;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendWeeklyReportsCommand extends Command
{
    protected $signature = 'workapp:send-weekly-reports {--date= : Ngày trong tuần cần báo cáo}';

    protected $description = 'Gửi báo cáo hiệu suất tuần qua email';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $tz = DateTimeHelper::appTimezone();
        $dateOpt = $this->option('date');
        $target = $dateOpt ? CarbonImmutable::parse((string) $dateOpt, $tz) : DateTimeHelper::nowInApp();

        $sent = 0;
        User::query()->chunkById(50, function ($users) use ($dispatcher, $target, &$sent): void {
            foreach ($users as $user) {
                if ($dispatcher->sendWeeklyReportForUser($user, $target)) {
                    $sent++;
                }
            }
        });

        $this->info("Đã đưa {$sent} báo cáo tuần vào hàng đợi.");

        return self::SUCCESS;
    }
}
