<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskRollover;
use App\Services\RolloverService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RolloverController extends Controller
{
    public function __construct(
        private readonly RolloverService $rolloverService,
    ) {}

    public function rolloverTask(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('update', $task);

        $data = $request->validate([
            'target_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $moved = $this->rolloverService->rolloverSingleTask(
            $task,
            (string) $data['target_date'],
            'manual',
            'user',
            'Chuyển ngày thủ công',
        );

        return back()->with('status', $moved ? 'Đã chuyển công việc sang ngày mới.' : 'Không thể chuyển công việc này.');
    }

    public function rolloverDay(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'from_date' => ['required', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $fromDate = (string) $data['from_date'];
        $toDate = $data['to_date'] ?? CarbonImmutable::parse($fromDate)->addDay()->toDateString();

        $count = $this->rolloverService->manualRolloverDay($request->user(), $fromDate, (string) $toDate);

        return redirect()->route('daily-plan.index', ['date' => $toDate])
            ->with('status', "Đã chuyển {$count} công việc chưa hoàn thành sang ngày mới.");
    }

    public function undo(Request $request, TaskRollover $rollover): RedirectResponse
    {
        if ($rollover->user_id !== $request->user()->id) {
            abort(403);
        }

        $this->rolloverService->undoRollover($request->user(), $rollover);

        return back()->with('status', 'Đã hoàn tác lần chuyển ngày.');
    }
}
