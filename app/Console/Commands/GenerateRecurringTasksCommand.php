<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\RecurrenceService;
use App\Services\SchedulerRunService;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class GenerateRecurringTasksCommand extends Command
{
    protected $signature = 'workapp:generate-recurring-tasks
                            {--date= : Ngày sinh công việc định kỳ dạng Y-m-d}
                            {--dry-run : Chạy thử không ghi dữ liệu}';

    protected $description = 'Sinh các công việc định kỳ đến hạn theo quy tắc lặp';

    public function handle(RecurrenceService $recurrenceService, SchedulerRunService $schedulerRunService): int
    {
        $tz = DateTimeHelper::appTimezone();
        $dateOption = $this->option('date');
        $targetDate = $dateOption ? CarbonImmutable::parse((string) $dateOption, $tz) : DateTimeHelper::nowInApp();
        $dryRun = (bool) $this->option('dry-run');

        $startMs = (int) round(microtime(true) * 1000);
        Log::info('Bắt đầu workapp:generate-recurring-tasks', ['date' => $targetDate->toDateString(), 'dry_run' => $dryRun]);

        $run = $dryRun ? null : $schedulerRunService->begin('workapp:generate-recurring-tasks', $targetDate->toDateString());
        if (! $dryRun && $run === null) {
            $this->info("Lệnh sinh việc định kỳ cho ngày {$targetDate->toDateString()} đã chạy hoặc đang chạy.");

            return self::SUCCESS;
        }

        try {
            $result = $recurrenceService->generateAllForDateRange($targetDate, $targetDate, $dryRun);
            $durationMs = max(0, (int) round(microtime(true) * 1000) - $startMs);

            if ($run !== null) {
                $schedulerRunService->complete($run, $result['processed'], $result['skipped'], $result['failed'], $durationMs);
            }

            Log::info('Hoàn tất workapp:generate-recurring-tasks', array_merge($result, ['duration_ms' => $durationMs]));
            $this->info("Định kỳ ({$targetDate->toDateString()}): tạo {$result['processed']}, bỏ qua {$result['skipped']}, lỗi {$result['failed']}.");

            return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
        } catch (\Throwable $e) {
            $durationMs = max(0, (int) round(microtime(true) * 1000) - $startMs);
            if ($run !== null) {
                $schedulerRunService->fail($run, $e->getMessage(), $durationMs);
            }
            Log::error('Lỗi workapp:generate-recurring-tasks', ['error' => $e->getMessage()]);

            return self::FAILURE;
        }
    }
}
