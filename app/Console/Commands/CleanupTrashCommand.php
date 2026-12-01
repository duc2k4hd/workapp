<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Goal;
use App\Models\Note;
use App\Models\Project;
use App\Models\RecurringRule;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupTrashCommand extends Command
{
    protected $signature = 'workapp:cleanup-trash';

    protected $description = 'Tự động xóa vĩnh viễn các công việc/dự án/mục tiêu trong thùng rác đã quá hạn lưu giữ';

    public function handle(): int
    {
        $totalDeleted = 0;

        User::query()->with('setting')->chunkById(50, function ($users) use (&$totalDeleted): void {
            foreach ($users as $user) {
                $days = max(1, (int) ($user->setting?->trash_retention_days ?? config('workapp.trash_retention_days', 30)));
                $cutoff = now()->subDays($days);

                // Dọn Task quá hạn & xóa file đính kèm vật lý liên quan
                Task::onlyTrashed()
                    ->where('user_id', $user->id)
                    ->where('deleted_at', '<=', $cutoff)
                    ->chunkById(100, function ($tasks) use (&$totalDeleted): void {
                        foreach ($tasks as $task) {
                            $this->deleteAttachmentsFor(Task::class, $task->id);
                            $task->forceDelete();
                            $totalDeleted++;
                        }
                    });

                // Dọn Project quá hạn & file đính kèm liên quan
                Project::onlyTrashed()
                    ->where('user_id', $user->id)
                    ->where('deleted_at', '<=', $cutoff)
                    ->chunkById(50, function ($projects) use (&$totalDeleted): void {
                        foreach ($projects as $project) {
                            $this->deleteAttachmentsFor(Project::class, $project->id);
                            $project->forceDelete();
                            $totalDeleted++;
                        }
                    });

                Goal::onlyTrashed()
                    ->where('user_id', $user->id)
                    ->where('deleted_at', '<=', $cutoff)
                    ->forceDelete();

                Note::onlyTrashed()
                    ->where('user_id', $user->id)
                    ->where('deleted_at', '<=', $cutoff)
                    ->forceDelete();

                RecurringRule::onlyTrashed()
                    ->where('user_id', $user->id)
                    ->where('deleted_at', '<=', $cutoff)
                    ->forceDelete();
            }
        });

        $this->info("Đã dọn {$totalDeleted} mục trong thùng rác quá hạn lưu giữ.");

        return self::SUCCESS;
    }

    private function deleteAttachmentsFor(string $morphType, int $morphId): void
    {
        TaskAttachment::withTrashed()
            ->where(function ($q) use ($morphType): void {
                $q->where('attachable_type', $morphType)
                    ->orWhere('attachable_type', class_basename($morphType));
            })
            ->where('attachable_id', $morphId)
            ->get()
            ->each(function (TaskAttachment $attachment): void {
                if (Storage::disk($attachment->disk)->exists($attachment->path)) {
                    Storage::disk($attachment->disk)->delete($attachment->path);
                }
                $attachment->forceDelete();
            });
    }
}
