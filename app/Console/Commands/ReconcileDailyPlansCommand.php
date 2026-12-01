<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\RolloverService;
use App\Services\SchedulerRunService;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileDailyPlansCommand extends Command
{
    protected $signature = 'workapp:reconcile-daily-plans
                            {--date= : Mốc ngày hiện tại dạng Y-m-d}
                            {--dry-run : Chạy thử không ghi dữ liệu}';

    protected $description = 'Đối soát và phục hồi các tác vụ rollover/định kỳ bị bỏ sót khi hệ thống ngừng hoạt động';

    public function handle(RolloverService $rolloverService, SchedulerRunService $schedulerRunService): int
    {
        $tz = DateTimeHelper::appTimezone();
        $dateOption = $this->option('date');
        $nowApp = $dateOption ? CarbonImmutable::parse((string) $dateOption, $tz) : DateTimeHelper::nowInApp();
        $dryRun = (bool) $this->option('dry-run');

        $startMs = (int) round(microtime(true) * 1000);
        $runKey = $nowApp->format('Y-m-d_H-i');
        $run = $dryRun ? null : $schedulerRunService->begin('workapp:reconcile-daily-plans', $runKey, [], true);

        try {
            $res = $rolloverService->reconcile($nowApp, $dryRun);
            $durationMs = max(0, (int) round(microtime(true) * 1000) - $startMs);

            if ($run !== null) {
                $schedulerRunService->complete(
                    $run,
                    $res['rollover_processed'] + $res['recurring_processed'],
                    $res['rollover_skipped'],
                    0,
                    $durationMs,
                    $res,
                );
            }

            Log::info('Hoàn tất workapp:reconcile-daily-plans', array_merge($res, ['duration_ms' => $durationMs]));
            $this->info("Đối soát ({$nowApp->toDateString()}): rollover {$res['rollover_processed']}, định kỳ {$res['recurring_processed']}, snapshot {$res['closed_snapshots']}.");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $durationMs = max(0, (int) round(microtime(true) * 1000) - $startMs);
            if ($run !== null) {
                $schedulerRunService->fail($run, $e->getMessage(), $durationMs);
            }
            Log::error('Lỗi workapp:reconcile-daily-plans', ['error' => $e->getMessage()]);

            return self::FAILURE;
        }
    }
}
