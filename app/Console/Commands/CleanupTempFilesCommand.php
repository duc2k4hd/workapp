<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\AttachmentService;
use Illuminate\Console\Command;

class CleanupTempFilesCommand extends Command
{
    protected $signature = 'workapp:cleanup-temp-files';

    protected $description = 'Dọn các tệp đính kèm đã xóa vĩnh viễn hoặc quá hạn giữ dữ liệu';

    public function handle(AttachmentService $attachmentService): int
    {
        $days = (int) config('workapp.trash_retention_days', 30);
        $cleaned = $attachmentService->cleanupOrphans($days);

        $this->info("Đã dọn {$cleaned} tệp đính kèm quá hạn lưu trữ.");

        return self::SUCCESS;
    }
}
