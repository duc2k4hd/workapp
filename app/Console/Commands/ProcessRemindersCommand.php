<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\NotificationDispatcher;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class ProcessRemindersCommand extends Command
{
    protected $signature = 'workapp:process-reminders {--now= : Thời điểm kiểm tra theo múi giờ nghiệp vụ}';

    protected $description = 'Xử lý nhắc nhở công việc, deadline sắp đến, quá hạn và trì hoãn nhiều lần';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $tz = DateTimeHelper::appTimezone();
        $nowOpt = $this->option('now');
        $nowApp = $nowOpt ? CarbonImmutable::parse((string) $nowOpt, $tz) : DateTimeHelper::nowInApp();

        $res = $dispatcher->processTaskAlerts($nowApp);
        $this->info("Đã xử lý {$res['processed']} thông báo/nhắc nhở công việc.");

        return self::SUCCESS;
    }
}
