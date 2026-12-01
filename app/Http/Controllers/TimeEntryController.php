<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Services\TimeTrackingService;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimeEntryController extends Controller
{
    public function __construct(
        private readonly TimeTrackingService $timeTrackingService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $todayStr = DateTimeHelper::todayInApp();

        $activeEntry = $this->timeTrackingService->activeEntry($user);
        $entries = TimeEntry::query()
            ->where('user_id', $user->id)
            ->whereNotNull('ended_at')
            ->with('task:id,title,project_id')
            ->latest('started_at')
            ->paginate(20);

        $dailyTotals = $this->timeTrackingService->dailyTotalsInRange(
            $user,
            CarbonImmutable::parse($todayStr)->subDays(6)->toDateString(),
            $todayStr
        );

        $tasks = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
            ->orderByDesc('is_pinned')
            ->orderBy('scheduled_date')
            ->limit(50)
            ->get(['id', 'title', 'estimated_minutes', 'actual_minutes']);

        return view('focus.index', [
            'activeEntry' => $activeEntry,
            'entries' => $entries,
            'todaySeconds' => $dailyTotals[$todayStr] ?? 0,
            'dailyTotals' => $dailyTotals,
            'tasks' => $tasks,
        ]);
    }

    public function start(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'task_id' => ['nullable', 'integer'],
            'mode' => ['nullable', 'in:timer,pomodoro'],
            'pomodoro_minutes' => ['nullable', 'integer', 'min:1', 'max:180'],
            'stop_previous' => ['nullable', 'boolean'],
        ]);

        $task = ! empty($data['task_id']) ? Task::query()->findOrFail((int) $data['task_id']) : null;

        $entry = $this->timeTrackingService->start(
            $request->user(),
            $task,
            (string) ($data['mode'] ?? 'timer'),
            isset($data['pomodoro_minutes']) ? (int) $data['pomodoro_minutes'] : null,
            (bool) ($data['stop_previous'] ?? false),
        );

        if ($request->expectsJson()) {
            return response()->json(['entry' => $entry], 201);
        }

        return redirect()->route('focus.index')->with('status', 'Đã bắt đầu tính giờ làm việc.');
    }

    public function pause(Request $request, TimeEntry $entry): RedirectResponse
    {
        if ($entry->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->timeTrackingService->pause($request->user(), $entry);

        return back()->with('status', 'Đã tạm dừng bộ đếm.');
    }

    public function resume(Request $request, TimeEntry $entry): RedirectResponse
    {
        if ($entry->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->timeTrackingService->resume($request->user(), $entry);

        return back()->with('status', 'Đã tiếp tục bộ đếm.');
    }

    public function stop(Request $request, TimeEntry $entry): RedirectResponse
    {
        if ($entry->user_id !== $request->user()->id) {
            abort(403);
        }

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->timeTrackingService->stop($request->user(), $entry, $data['note'] ?? null);

        return back()->with('status', 'Đã kết thúc và lưu phiên làm việc.');
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'task_id' => ['nullable', 'integer'],
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $tz = DateTimeHelper::appTimezone();
        $task = ! empty($data['task_id']) ? Task::query()->findOrFail((int) $data['task_id']) : null;

        $this->timeTrackingService->createManual(
            $request->user(),
            $task,
            CarbonImmutable::parse((string) $data['started_at'], $tz),
            CarbonImmutable::parse((string) $data['ended_at'], $tz),
            $data['note'] ?? null,
        );

        return back()->with('status', 'Đã ghi nhận thời gian làm việc thủ công.');
    }

    public function update(Request $request, TimeEntry $entry): RedirectResponse
    {
        if ($entry->user_id !== $request->user()->id) {
            abort(403);
        }

        $data = $request->validate([
            'started_at' => ['required', 'date'],
            'ended_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $tz = DateTimeHelper::appTimezone();
        $this->timeTrackingService->updateEntry(
            $request->user(),
            $entry,
            CarbonImmutable::parse((string) $data['started_at'], $tz),
            CarbonImmutable::parse((string) $data['ended_at'], $tz),
            $data['note'] ?? null,
        );

        return back()->with('status', 'Đã cập nhật phiên làm việc.');
    }

    public function destroy(Request $request, TimeEntry $entry): RedirectResponse
    {
        if ($entry->user_id !== $request->user()->id) {
            abort(403);
        }

        $task = $entry->task;
        $entry->delete();

        if ($task !== null) {
            $this->timeTrackingService->recalculateTaskActualMinutes($task);
        }

        return back()->with('status', 'Đã xóa phiên làm việc.');
    }
}
