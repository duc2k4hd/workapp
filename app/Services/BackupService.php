<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class BackupService
{
    private const BACKUP_DIR = 'backups';

    /**
     * Danh sách bảng được sao lưu theo thứ tự cha -> con để restore không vướng khóa ngoại.
     *
     * @var list<string>
     */
    private const TABLES_IN_ORDER = [
        'user_settings',
        'notification_preferences',
        'projects',
        'goals',
        'goal_milestones',
        'tags',
        'recurring_rules',
        'tasks',
        'task_tags',
        'task_checklists',
        'task_reminders',
        'task_rollovers',
        'task_activities',
        'daily_plans',
        'daily_plan_tasks',
        'weekly_plans',
        'weekly_plan_tasks',
        'monthly_plans',
        'monthly_plan_tasks',
        'time_entries',
        'notes',
        'saved_filters',
        'task_attachments',
        'notifications',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listBackups(): array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::BACKUP_DIR)) {
            return [];
        }

        $files = $disk->files(self::BACKUP_DIR);
        $items = [];

        foreach ($files as $path) {
            $name = basename($path);
            if (! str_ends_with(strtolower($name), '.zip')) {
                continue;
            }
            $size = (int) $disk->size($path);
            $ts = (int) $disk->lastModified($path);

            $items[] = [
                'filename' => $name,
                'path' => $path,
                'size_bytes' => $size,
                'size_formatted' => $this->formatBytes($size),
                'created_at_ts' => $ts,
                'created_at_formatted' => DateTimeHelper::formatDateTime(CarbonImmutable::createFromTimestamp($ts)),
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['created_at_ts'] <=> $a['created_at_ts']);

        return $items;
    }

    /**
     * Tạo gói sao lưu `.zip` tại `storage/app/private/backups/` (ngoài thư mục public).
     *
     * @return array<string, mixed>
     */
    public function createBackup(User $user, int $retainCount = 14): array
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory(self::BACKUP_DIR);

        $nowApp = DateTimeHelper::nowInApp();
        $filename = 'workapp-backup-'.$nowApp->format('Ymd-His').'-'.substr(bin2hex(random_bytes(2)), 0, 4).'.zip';
        $relativePath = self::BACKUP_DIR.'/'.$filename;
        $fullPath = $disk->path($relativePath);

        $data = $this->collectUserData($user);
        $counts = array_map(static fn (array $rows): int => count($rows), $data);

        $manifest = [
            'app' => 'Work App',
            'version' => '1.0',
            'user_id' => $user->id,
            'user_email' => $user->email,
            'timezone' => DateTimeHelper::appTimezone(),
            'created_at' => $nowApp->toIso8601String(),
            'counts' => $counts,
        ];

        $zip = new ZipArchive;
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Không thể tạo tệp nén sao lưu.');
        }

        $zip->addFromString('manifest.json', (string) json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $zip->addFromString('data.json', (string) json_encode($data, JSON_UNESCAPED_UNICODE));

        // Đóng gói avatar và tệp đính kèm của user
        if (! empty($user->avatar_path) && Storage::disk('public')->exists($user->avatar_path)) {
            $zip->addFromString('files/public/'.ltrim($user->avatar_path, '/'), (string) Storage::disk('public')->get($user->avatar_path));
        }

        foreach ($data['task_attachments'] as $att) {
            $attDisk = (string) ($att['disk'] ?? 'local');
            $attPath = (string) ($att['path'] ?? '');
            if ($attPath !== '' && Storage::disk($attDisk)->exists($attPath)) {
                $prefix = $attDisk === 'public' ? 'files/public/' : 'files/private/';
                $zip->addFromString($prefix.ltrim($attPath, '/'), (string) Storage::disk($attDisk)->get($attPath));
            }
        }

        $zip->close();

        $this->pruneOldBackups($retainCount);

        $size = (int) $disk->size($relativePath);

        return [
            'filename' => $filename,
            'path' => $relativePath,
            'full_path' => $fullPath,
            'size_bytes' => $size,
            'size_formatted' => $this->formatBytes($size),
            'counts' => $counts,
        ];
    }

    /**
     * Khôi phục toàn bộ dữ liệu & tệp từ file sao lưu `.zip` với kiểm tra an toàn chống Zip Slip.
     *
     * @return array<string, int>
     */
    public function restoreFromBackup(User $user, string $zipFullPath): array
    {
        if (! is_file($zipFullPath)) {
            throw ValidationException::withMessages(['backup' => 'Không tìm thấy tệp sao lưu.']);
        }

        $zip = new ZipArchive;
        if ($zip->open($zipFullPath) !== true) {
            throw ValidationException::withMessages(['backup' => 'Tệp sao lưu không hợp lệ hoặc bị hỏng.']);
        }

        try {
            // Chống Path Traversal / Zip Slip
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = (string) $zip->getNameIndex($i);
                if (str_contains($entryName, '..') || str_starts_with($entryName, '/') || str_contains($entryName, "\0")) {
                    throw ValidationException::withMessages(['backup' => 'Phát hiện đường dẫn không an toàn trong tệp sao lưu.']);
                }
            }

            $manifestRaw = $zip->getFromName('manifest.json');
            $dataRaw = $zip->getFromName('data.json');
            if ($manifestRaw === false || $dataRaw === false) {
                throw ValidationException::withMessages(['backup' => 'Tệp sao lưu thiếu manifest.json hoặc data.json.']);
            }

            $manifest = json_decode($manifestRaw, true);
            $data = json_decode($dataRaw, true);
            if (! is_array($manifest) || ! is_array($data)) {
                throw ValidationException::withMessages(['backup' => 'Dữ liệu JSON trong tệp sao lưu không hợp lệ.']);
            }

            $restoredCounts = DB::transaction(function () use ($user, $data): array {
                // Xóa dữ liệu hiện tại của user theo thứ tự con -> cha
                $this->purgeUserDataInReverseOrder($user);

                $counts = [];
                foreach (self::TABLES_IN_ORDER as $table) {
                    $rows = $data[$table] ?? [];
                    if (! is_array($rows) || $rows === []) {
                        $counts[$table] = 0;

                        continue;
                    }

                    $normalized = array_map(function (array $row) use ($user, $table): array {
                        if (array_key_exists('user_id', $row) && $table !== 'task_tags') {
                            $row['user_id'] = $user->id;
                        }

                        return $row;
                    }, $rows);

                    foreach (array_chunk($normalized, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }

                    $counts[$table] = count($normalized);
                }

                return $counts;
            });

            // Khôi phục tệp đính kèm & avatar
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = (string) $zip->getNameIndex($i);
                if (str_ends_with($entryName, '/')) {
                    continue;
                }

                if (str_starts_with($entryName, 'files/public/')) {
                    $target = substr($entryName, strlen('files/public/'));
                    Storage::disk('public')->put($target, (string) $zip->getFromIndex($i));
                } elseif (str_starts_with($entryName, 'files/private/')) {
                    $target = substr($entryName, strlen('files/private/'));
                    Storage::disk('local')->put($target, (string) $zip->getFromIndex($i));
                }
            }

            return $restoredCounts;
        } finally {
            $zip->close();
        }
    }

    public function resolveBackupPath(string $filename): string
    {
        if (! preg_match('/^[a-zA-Z0-9._-]+\.zip$/', $filename)) {
            throw ValidationException::withMessages(['filename' => 'Tên tệp sao lưu không hợp lệ.']);
        }

        $relativePath = self::BACKUP_DIR.'/'.$filename;
        $disk = Storage::disk('local');
        if (! $disk->exists($relativePath)) {
            abort(404, 'Không tìm thấy tệp sao lưu.');
        }

        return $disk->path($relativePath);
    }

    public function deleteBackup(string $filename): void
    {
        $this->resolveBackupPath($filename);
        Storage::disk('local')->delete(self::BACKUP_DIR.'/'.$filename);
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function collectUserData(User $user): array
    {
        $projectIds = DB::table('projects')->where('user_id', $user->id)->pluck('id')->all();
        $goalIds = DB::table('goals')->where('user_id', $user->id)->pluck('id')->all();
        $taskIds = DB::table('tasks')->where('user_id', $user->id)->pluck('id')->all();
        $dailyPlanIds = DB::table('daily_plans')->where('user_id', $user->id)->pluck('id')->all();
        $weeklyPlanIds = DB::table('weekly_plans')->where('user_id', $user->id)->pluck('id')->all();
        $monthlyPlanIds = DB::table('monthly_plans')->where('user_id', $user->id)->pluck('id')->all();

        $toArrays = static fn ($collection): array => array_map(
            static fn ($row): array => (array) $row,
            $collection->all()
        );

        return [
            'user_settings' => $toArrays(DB::table('user_settings')->where('user_id', $user->id)->get()),
            'notification_preferences' => $toArrays(DB::table('notification_preferences')->where('user_id', $user->id)->get()),
            'projects' => $toArrays(DB::table('projects')->where('user_id', $user->id)->get()),
            'goals' => $toArrays(DB::table('goals')->where('user_id', $user->id)->get()),
            'goal_milestones' => $goalIds === [] ? [] : $toArrays(DB::table('goal_milestones')->whereIn('goal_id', $goalIds)->get()),
            'tags' => $toArrays(DB::table('tags')->where('user_id', $user->id)->get()),
            'recurring_rules' => $toArrays(DB::table('recurring_rules')->where('user_id', $user->id)->get()),
            'tasks' => $toArrays(DB::table('tasks')->where('user_id', $user->id)->get()),
            'task_tags' => $taskIds === [] ? [] : $toArrays(DB::table('task_tags')->whereIn('task_id', $taskIds)->get()),
            'task_checklists' => $taskIds === [] ? [] : $toArrays(DB::table('task_checklists')->whereIn('task_id', $taskIds)->get()),
            'task_reminders' => $toArrays(DB::table('task_reminders')->where('user_id', $user->id)->get()),
            'task_rollovers' => $toArrays(DB::table('task_rollovers')->where('user_id', $user->id)->get()),
            'task_activities' => $toArrays(DB::table('task_activities')->where('user_id', $user->id)->get()),
            'daily_plans' => $toArrays(DB::table('daily_plans')->where('user_id', $user->id)->get()),
            'daily_plan_tasks' => $dailyPlanIds === [] ? [] : $toArrays(DB::table('daily_plan_tasks')->whereIn('daily_plan_id', $dailyPlanIds)->get()),
            'weekly_plans' => $toArrays(DB::table('weekly_plans')->where('user_id', $user->id)->get()),
            'weekly_plan_tasks' => $weeklyPlanIds === [] ? [] : $toArrays(DB::table('weekly_plan_tasks')->whereIn('weekly_plan_id', $weeklyPlanIds)->get()),
            'monthly_plans' => $toArrays(DB::table('monthly_plans')->where('user_id', $user->id)->get()),
            'monthly_plan_tasks' => $monthlyPlanIds === [] ? [] : $toArrays(DB::table('monthly_plan_tasks')->whereIn('monthly_plan_id', $monthlyPlanIds)->get()),
            'time_entries' => $toArrays(DB::table('time_entries')->where('user_id', $user->id)->get()),
            'notes' => $toArrays(DB::table('notes')->where('user_id', $user->id)->get()),
            'saved_filters' => $toArrays(DB::table('saved_filters')->where('user_id', $user->id)->get()),
            'task_attachments' => $toArrays(DB::table('task_attachments')->where('user_id', $user->id)->get()),
            'notifications' => $toArrays(DB::table('notifications')->where('user_id', $user->id)->get()),
        ];
    }

    private function purgeUserDataInReverseOrder(User $user): void
    {
        $taskIds = DB::table('tasks')->where('user_id', $user->id)->pluck('id')->all();
        $goalIds = DB::table('goals')->where('user_id', $user->id)->pluck('id')->all();
        $dailyPlanIds = DB::table('daily_plans')->where('user_id', $user->id)->pluck('id')->all();
        $weeklyPlanIds = DB::table('weekly_plans')->where('user_id', $user->id)->pluck('id')->all();
        $monthlyPlanIds = DB::table('monthly_plans')->where('user_id', $user->id)->pluck('id')->all();

        DB::table('notifications')->where('user_id', $user->id)->delete();
        DB::table('task_attachments')->where('user_id', $user->id)->delete();
        DB::table('saved_filters')->where('user_id', $user->id)->delete();
        DB::table('notes')->where('user_id', $user->id)->delete();
        DB::table('time_entries')->where('user_id', $user->id)->delete();

        if ($monthlyPlanIds !== []) {
            DB::table('monthly_plan_tasks')->whereIn('monthly_plan_id', $monthlyPlanIds)->delete();
        }
        DB::table('monthly_plans')->where('user_id', $user->id)->delete();

        if ($weeklyPlanIds !== []) {
            DB::table('weekly_plan_tasks')->whereIn('weekly_plan_id', $weeklyPlanIds)->delete();
        }
        DB::table('weekly_plans')->where('user_id', $user->id)->delete();

        if ($dailyPlanIds !== []) {
            DB::table('daily_plan_tasks')->whereIn('daily_plan_id', $dailyPlanIds)->delete();
        }
        DB::table('daily_plans')->where('user_id', $user->id)->delete();

        DB::table('task_activities')->where('user_id', $user->id)->delete();
        DB::table('task_rollovers')->where('user_id', $user->id)->delete();
        DB::table('task_reminders')->where('user_id', $user->id)->delete();

        if ($taskIds !== []) {
            DB::table('task_checklists')->whereIn('task_id', $taskIds)->delete();
            DB::table('task_tags')->whereIn('task_id', $taskIds)->delete();
            // Clear self-referencing parent_id trước khi xóa tasks để tránh vướng FK trên MySQL.
            DB::table('tasks')->where('user_id', $user->id)->update(['parent_id' => null]);
        }
        DB::table('tasks')->where('user_id', $user->id)->delete();

        DB::table('recurring_rules')->where('user_id', $user->id)->delete();
        DB::table('tags')->where('user_id', $user->id)->delete();

        if ($goalIds !== []) {
            DB::table('goal_milestones')->whereIn('goal_id', $goalIds)->delete();
        }
        DB::table('goals')->where('user_id', $user->id)->delete();
        DB::table('projects')->where('user_id', $user->id)->delete();
        DB::table('notification_preferences')->where('user_id', $user->id)->delete();
        DB::table('user_settings')->where('user_id', $user->id)->delete();
    }

    private function pruneOldBackups(int $retainCount): void
    {
        if ($retainCount < 1) {
            return;
        }

        $items = $this->listBackups();
        if (count($items) <= $retainCount) {
            return;
        }

        foreach (array_slice($items, $retainCount) as $old) {
            Storage::disk('local')->delete($old['path']);
        }
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
