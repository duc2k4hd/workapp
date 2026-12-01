<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NotificationDispatcher;
use App\Support\DateTimeHelper;
use Illuminate\Console\Command;

class SendMonthlyReportsCommand extends Command
{
    protected $signature = 'workapp:send-monthly-reports {--year= : Năm} {--month= : Tháng}';

    protected $description = 'Gửi báo cáo tổng kết hiệu suất tháng qua email';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $prevMonth = DateTimeHelper::nowInApp()->subMonth();
        $year = (int) ($this->option('year') ?: $prevMonth->year);
        $month = (int) ($this->option('month') ?: $prevMonth->month);

        $sent = 0;
        User::query()->chunkById(50, function ($users) use ($dispatcher, $year, $month, &$sent): void {
            foreach ($users as $user) {
                if ($dispatcher->sendMonthlyReportForUser($user, $year, $month)) {
                    $sent++;
                }
            }
        });

        $this->info("Đã đưa {$sent} báo cáo tháng {$month}/{$year} vào hàng đợi.");

        return self::SUCCESS;
    }
}
