<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupCommand extends Command
{
    protected $signature = 'workapp:backup {--retain=14 : Số bản sao lưu giữ lại gần nhất}';

    protected $description = 'Sao lưu toàn bộ dữ liệu và tệp đính kèm Work App ra storage/app/private/backups';

    public function handle(BackupService $backupService): int
    {
        $retain = max(1, (int) $this->option('retain'));

        User::query()->orderBy('id')->chunkById(50, function ($users) use ($backupService, $retain): void {
            foreach ($users as $user) {
                $result = $backupService->createBackup($user, $retain);
                $this->info("Đã sao lưu cho {$user->email}: {$result['filename']} ({$result['size_formatted']})");
            }
        });

        return self::SUCCESS;
    }
}
