<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskReminder;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskReminderController extends Controller
{
    public function store(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'remind_at' => ['required', 'date'],
            'channel' => ['nullable', 'in:app,email,both'],
        ]);

        $remindUtc = CarbonImmutable::parse((string) $data['remind_at'], DateTimeHelper::appTimezone())
            ->setTimezone('UTC');

        $reminder = $task->reminders()->create([
            'user_id' => $request->user()->id,
            'remind_at' => $remindUtc,
            'channel' => $data['channel'] ?? 'both',
            'status' => 'pending',
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'reminder' => [
                    'id' => $reminder->id,
                    'remind_at_formatted' => DateTimeHelper::formatDateTime($reminder->remind_at),
                    'channel' => $reminder->channel,
                ],
            ], 201);
        }

        return back()->with('status', 'Đã đặt nhắc nhở công việc.');
    }

    public function destroy(Request $request, TaskReminder $reminder): JsonResponse|RedirectResponse
    {
        if ($reminder->user_id !== $request->user()->id) {
            abort(403);
        }

        $reminder->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã xóa nhắc nhở.']);
        }

        return back()->with('status', 'Đã xóa nhắc nhở.');
    }
}
