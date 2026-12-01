<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Task;
use App\Services\CalendarService;
use App\Services\IcsExportService;
use App\Services\TaskService;
use App\Support\DateTimeHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(
        private readonly CalendarService $calendarService,
        private readonly IcsExportService $icsExportService,
        private readonly TaskService $taskService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $todayStr = DateTimeHelper::todayInApp();

        $mode = (string) $request->query('mode', 'month');
        if (! in_array($mode, ['day', 'week', 'month', 'agenda'], true)) {
            $mode = 'month';
        }

        $anchorDate = (string) $request->query('date', $todayStr);
        $calendar = $this->calendarService->buildCalendarData($user, $mode, $anchorDate, $request->only(['project_id', 'status', 'tag_id']));
        $anchor = $calendar['anchor'];

        $prevDate = match ($mode) {
            'day' => $anchor->subDay()->toDateString(),
            'week' => $anchor->subWeek()->toDateString(),
            'agenda' => $anchor->subDays(14)->toDateString(),
            default => $anchor->subMonth()->toDateString(),
        };

        $nextDate = match ($mode) {
            'day' => $anchor->addDay()->toDateString(),
            'week' => $anchor->addWeek()->toDateString(),
            'agenda' => $anchor->addDays(14)->toDateString(),
            default => $anchor->addMonth()->toDateString(),
        };

        return view('calendar.index', array_merge($calendar, [
            'todayDate' => $todayStr,
            'prevDate' => $prevDate,
            'nextDate' => $nextDate,
            'projects' => $user->projects()->orderBy('name')->get(['id', 'name', 'color']),
            'tags' => $user->tags()->orderBy('name')->get(['id', 'name', 'color']),
            'statuses' => TaskStatus::cases(),
            'priorities' => TaskPriority::cases(),
        ]));
    }

    public function moveTask(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'scheduled_date' => ['required', 'date_format:Y-m-d'],
            'scheduled_start_time' => ['nullable', 'date_format:H:i'],
            'scheduled_end_time' => ['nullable', 'date_format:H:i', 'after_or_equal:scheduled_start_time'],
        ]);

        // Cập nhật scheduled_date không tự động đổi deadline.
        $updated = $this->taskService->update($request->user(), $task, $data);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Đã cập nhật lịch công việc.', 'scheduled_date' => $updated->scheduled_date?->toDateString()]);
        }

        return back()->with('status', 'Đã đổi ngày trên lịch.');
    }

    public function exportIcs(Request $request): Response
    {
        $now = DateTimeHelper::nowInApp();
        $fromDate = (string) $request->query('from', $now->startOfMonth()->toDateString());
        $toDate = (string) $request->query('to', $now->endOfMonth()->toDateString());

        $icsContent = $this->icsExportService->exportForUser($request->user(), $fromDate, $toDate);

        return response($icsContent, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="workapp-calendar.ics"',
        ]);
    }
}
