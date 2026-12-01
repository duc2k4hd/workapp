<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RecurrenceFrequency;
use App\Enums\TaskPriority;
use App\Http\Requests\Recurring\StoreRecurringRuleRequest;
use App\Models\RecurringRule;
use App\Services\RecurrenceService;
use App\Support\DateTimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RecurringRuleController extends Controller
{
    public function __construct(
        private readonly RecurrenceService $recurrenceService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $rules = RecurringRule::query()
            ->where('user_id', $user->id)
            ->with('project:id,name,color')
            ->orderBy('is_paused')
            ->orderByDesc('id')
            ->get();

        return view('recurring-tasks.index', [
            'rules' => $rules,
            'frequencies' => RecurrenceFrequency::cases(),
            'priorities' => TaskPriority::cases(),
            'projects' => $user->projects()->orderBy('name')->get(['id', 'name', 'color']),
            'todayDate' => DateTimeHelper::todayInApp(),
        ]);
    }

    public function store(StoreRecurringRuleRequest $request): RedirectResponse
    {
        $rule = $this->recurrenceService->createRule($request->user(), $request->validated());
        $today = DateTimeHelper::nowInApp();

        if ($this->recurrenceService->matchesDate($rule, $today, $request->user())) {
            $this->recurrenceService->generateForDate($rule, $today);
        }

        return redirect()->route('recurring-tasks.index')
            ->with('status', 'Đã tạo quy tắc công việc định kỳ.');
    }

    public function update(StoreRecurringRuleRequest $request, RecurringRule $recurringRule): RedirectResponse
    {
        Gate::authorize('update', $recurringRule);

        $validated = $request->validated();
        $scope = (string) ($validated['edit_scope'] ?? 'from_now');

        $this->recurrenceService->updateRule($recurringRule, $validated, $scope);

        return redirect()->route('recurring-tasks.index')
            ->with('status', 'Đã cập nhật quy tắc công việc định kỳ.');
    }

    public function togglePause(RecurringRule $recurringRule): RedirectResponse
    {
        Gate::authorize('update', $recurringRule);

        $recurringRule->update(['is_paused' => ! $recurringRule->is_paused]);

        return back()->with('status', $recurringRule->is_paused ? 'Đã tạm dừng quy tắc lặp.' : 'Đã tiếp tục quy tắc lặp.');
    }

    public function generateNow(RecurringRule $recurringRule): RedirectResponse
    {
        Gate::authorize('update', $recurringRule);

        $created = $this->recurrenceService->generateForDate($recurringRule, DateTimeHelper::nowInApp());

        return back()->with('status', $created !== null ? 'Đã sinh công việc cho hôm nay.' : 'Hôm nay không đến hạn hoặc công việc đã được tạo trước đó.');
    }

    public function destroy(RecurringRule $recurringRule): RedirectResponse
    {
        Gate::authorize('delete', $recurringRule);

        $recurringRule->delete();

        return back()->with('status', 'Đã xóa quy tắc công việc định kỳ.');
    }
}
