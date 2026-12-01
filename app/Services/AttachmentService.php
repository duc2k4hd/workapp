<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttachmentService
{
    /**
     * @var array<string, string>
     */
    private const IMAGE_MIME_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED_MIME_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'image/gif' => ['gif'],
        'application/pdf' => ['pdf'],
        'text/plain' => ['txt', 'md', 'csv'],
        'text/csv' => ['csv', 'txt'],
        'application/msword' => ['doc'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        'application/vnd.ms-excel' => ['xls'],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
        'application/zip' => ['zip'],
    ];

    /**
     * Upload file đính kèm an toàn. Ảnh dùng public disk, tài liệu dùng protected local disk.
     */
    public function upload(User $user, Task|Project $attachable, UploadedFile $file): TaskAttachment
    {
        $realMime = (string) ($file->getMimeType() ?: $file->getClientMimeType());
        $ext = strtolower($file->getClientOriginalExtension());

        if (! isset(self::ALLOWED_MIME_EXTENSIONS[$realMime]) || ! in_array($ext, self::ALLOWED_MIME_EXTENSIONS[$realMime], true)) {
            throw ValidationException::withMessages([
                'file' => 'Định dạng tệp không được hỗ trợ hoặc không khớp với nội dung thực tế.',
            ]);
        }

        $isImage = isset(self::IMAGE_MIME_MAP[$realMime]);
        $disk = $isImage ? 'public' : 'local';
        $safeFilename = Str::uuid()->toString().'.'.$ext;
        $directory = 'attachments/'.now()->format('Y/m');

        $storedPath = $file->storeAs($directory, $safeFilename, $disk);
        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'file' => 'Không thể lưu tệp đính kèm.',
            ]);
        }

        $safeOriginalName = mb_substr(basename($file->getClientOriginalName()), 0, 200);

        return TaskAttachment::query()->create([
            'user_id' => $user->id,
            'attachable_type' => $attachable->getMorphClass(),
            'attachable_id' => $attachable->getKey(),
            'disk' => $disk,
            'path' => $storedPath,
            'original_name' => $safeOriginalName,
            'mime_type' => $realMime,
            'size_bytes' => (int) $file->getSize(),
        ]);
    }

    public function softDelete(TaskAttachment $attachment): void
    {
        // Không xóa file vật lý ngay để hỗ trợ khôi phục nếu còn trong thùng rác.
        $attachment->delete();
    }

    /**
     * Dọn các file đính kèm đã xóa mềm quá hạn retention hoặc đã mồ côi khỏi DB.
     */
    public function cleanupOrphans(int $retentionDays = 30): int
    {
        $cutoff = now()->subDays(max(1, $retentionDays));
        $deletedCount = 0;

        TaskAttachment::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff)
            ->chunkById(100, function ($items) use (&$deletedCount): void {
                foreach ($items as $item) {
                    if (Storage::disk($item->disk)->exists($item->path)) {
                        Storage::disk($item->disk)->delete($item->path);
                    }
                    $item->forceDelete();
                    $deletedCount++;
                }
            });

        return $deletedCount;
    }
}
