<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Services\AttachmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function __construct(
        private readonly AttachmentService $attachmentService,
    ) {}

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $maxKb = (int) config('workapp.upload.max_file_size_kb', 10240);

        $data = $request->validate([
            'attachable_type' => ['required', 'in:task,project'],
            'attachable_id' => ['required', 'integer'],
            'file' => ['required', 'file', "max:{$maxKb}"],
        ], [
            'file.required' => 'Vui lòng chọn tệp đính kèm.',
            'file.max' => 'Dung lượng tệp vượt quá giới hạn cho phép.',
        ]);

        $attachable = $data['attachable_type'] === 'project'
            ? Project::query()->findOrFail((int) $data['attachable_id'])
            : Task::query()->findOrFail((int) $data['attachable_id']);

        Gate::authorize('update', $attachable);

        $attachment = $this->attachmentService->upload($request->user(), $attachable, $request->file('file'));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã tải lên tệp đính kèm.',
                'attachment' => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'size' => $attachment->formattedSize(),
                    'is_image' => $attachment->isImage(),
                    'preview_url' => $attachment->previewUrl(),
                    'download_url' => route('attachments.download', $attachment),
                ],
            ], 201);
        }

        return back()->with('status', 'Đã tải lên tệp đính kèm.');
    }

    public function download(Request $request, TaskAttachment $attachment): StreamedResponse
    {
        if ($attachment->user_id !== $request->user()->id) {
            abort(403);
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->path)) {
            abort(404);
        }

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Request $request, TaskAttachment $attachment): JsonResponse|RedirectResponse
    {
        if ($attachment->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->attachmentService->softDelete($attachment);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã xóa tệp đính kèm.']);
        }

        return back()->with('status', 'Đã xóa tệp đính kèm.');
    }
}
