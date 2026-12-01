<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\RolloverService;
use App\Services\SchedulerRunService;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RolloverTasksCommand extends Command
{
    protected $signature = 'workapp:rollover-tasks
                            {--date= : Ngày đích dạng Y-m-d theo múi giờ nghiệp vụ}
                            {--dry-run : Chạy thử không ghi thay đổi vào cơ sở dữ liệu}';

    protected $description = 'Tự động chuyển các công việc chưa hoàn thành của ngày trước sang ngày hiện tại';

    public function handle(RolloverService $rolloverService, SchedulerRunService $schedulerRunService): int
    {
        $tz = DateTimeHelper::appTimezone();
        $dateOption = $this->option('date');
        $todayApp = $dateOption ? CarbonImmutable::parse((string) $dateOption, $tz) : DateTimeHelper::nowInApp();
        $dryRun = (bool) $this->option('dry-run');

        $startMs = (int) round(microtime(true) * 1000);
        Log::info('Bắt đầu workapp:rollover-tasks', ['date' => $todayApp->toDateString(), 'dry_run' => $dryRun]);

        $run = $dryRun ? null : $schedulerRunService->begin('workapp:rollover-tasks', $todayApp->toDateString());
        if (! $dryRun && $run === null) {
            $this->info("Lệnh rollover cho ngày {$todayApp->toDateString()} đã chạy hoặc đang chạy.");

            return self::SUCCESS;
        }

        try {
            $result = $rolloverService->rolloverAllUsers($todayApp, 'auto', $dryRun);
            $durationMs = max(0, (int) round(microtime(true) * 1000) - $startMs);

            if ($run !== null) {
                $schedulerRunService->complete($run, $result['processed'], $result['skipped'], $result['failed'], $durationMs);
            }

            Log::info('Hoàn tất workapp:rollover-tasks', array_merge($result, ['duration_ms' => $durationMs]));
            $this->info("Rollover ({$todayApp->toDateString()}): xử lý {$result['processed']}, bỏ qua {$result['skipped']}, lỗi {$result['failed']}.");

            return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
        } catch (\Throwable $e) {
            $durationMs = max(0, (int) round(microtime(true) * 1000) - $startMs);
            if ($run !== null) {
                $schedulerRunService->fail($run, $e->getMessage(), $durationMs);
            }
            Log::error('Lỗi workapp:rollover-tasks', ['error' => $e->getMessage()]);

            return self::FAILURE;
        }
    }
}
