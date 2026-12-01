<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskChecklist;
use App\Services\ChecklistService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ChecklistController extends Controller
{
    public function __construct(
        private readonly ChecklistService $checklistService,
    ) {}

    public function store(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'content' => ['required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'content.required' => 'Vui lòng nhập nội dung mục kiểm tra.',
        ]);

        $item = $this->checklistService->add($task, (string) $data['content'], $data['note'] ?? null);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã thêm mục checklist.',
                'item' => $item,
            ], 201);
        }

        return back()->with('status', 'Đã thêm mục checklist.');
    }

    public function update(Request $request, TaskChecklist $checklist): JsonResponse|RedirectResponse
    {
        $task = $checklist->task()->firstOrFail();
        Gate::authorize('update', $task);

        $data = $request->validate([
            'content' => ['sometimes', 'required', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->checklistService->update($checklist, $data);

        if ($request->expectsJson()) {
            return response()->json(['item' => $updated]);
        }

        return back();
    }

    public function toggle(Request $request, TaskChecklist $checklist): JsonResponse|RedirectResponse
    {
        $task = $checklist->task()->firstOrFail();
        Gate::authorize('update', $task);

        $result = $this->checklistService->toggle($request->user(), $checklist);

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return back();
    }

    public function reorder(Request $request, Task $task): JsonResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer'],
        ]);

        $this->checklistService->reorder($task, array_map('intval', $data['item_ids']));

        return response()->json(['message' => 'Đã cập nhật thứ tự checklist.']);
    }

    public function destroy(Request $request, TaskChecklist $checklist): JsonResponse|RedirectResponse
    {
        $task = $checklist->task()->firstOrFail();
        Gate::authorize('update', $task);

        $this->checklistService->delete($checklist);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã xóa mục checklist.']);
        }

        return back();
    }

    public function convertToSubtask(Request $request, TaskChecklist $checklist): JsonResponse|RedirectResponse
    {
        $task = $checklist->task()->firstOrFail();
        Gate::authorize('update', $task);

        $subtask = $this->checklistService->convertToSubtask($request->user(), $checklist);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Đã chuyển thành công việc con.',
                'subtask' => [
                    'id' => $subtask->id,
                    'title' => $subtask->title,
                    'status' => $subtask->status->value,
                    'status_label' => $subtask->status->label(),
                    'priority' => $subtask->priority->value,
                ],
            ], 201);
        }

        return back()->with('status', 'Đã chuyển thành công việc con.');
    }
}
