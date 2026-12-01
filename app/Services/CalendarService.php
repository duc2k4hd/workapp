<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\RecurringRule;
use App\Models\Task;
use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class CalendarService
{
    public function __construct(
        private readonly RecurrenceService $recurrenceService,
    ) {}

    /**
     * Lấy dữ liệu lịch theo khoảng ngày (day, week, month, agenda).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildCalendarData(User $user, string $mode, string $anchorDate, array $filters = []): array
    {
        $anchor = CarbonImmutable::parse($anchorDate, DateTimeHelper::appTimezone());

        [$rangeStart, $rangeEnd] = match ($mode) {
            'day' => [$anchor->startOfDay(), $anchor->endOfDay()],
            'week' => [
                $anchor->startOfWeek(CarbonInterface::MONDAY)->startOfDay(),
                $anchor->startOfWeek(CarbonInterface::MONDAY)->addDays(6)->endOfDay(),
            ],
            'agenda' => [$anchor->startOfDay(), $anchor->addDays(13)->endOfDay()],
            default => [
                $anchor->startOfMonth()->startOfWeek(CarbonInterface::MONDAY)->startOfDay(),
                $anchor->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY)->endOfDay(),
            ],
        };

        $startStr = $rangeStart->toDateString();
        $endStr = $rangeEnd->toDateString();
        $startUtc = $rangeStart->setTimezone('UTC');
        $endUtc = $rangeEnd->setTimezone('UTC');

        $query = Task::query()
            ->where('user_id', $user->id)
            ->notArchived()
            ->where(function ($q) use ($startStr, $endStr, $startUtc, $endUtc): void {
                $q->where(function ($sq) use ($startStr, $endStr): void {
                    $sq->whereDate('scheduled_date', '>=', $startStr)
                        ->whereDate('scheduled_date', '<=', $endStr);
                })->orWhere(function ($dq) use ($startUtc, $endUtc): void {
                    $dq->whereNotNull('deadline')
                        ->whereBetween('deadline', [$startUtc, $endUtc]);
                });
            })
            ->with(['project:id,name,color', 'tags:id,name,color']);

        if (! empty($filters['project_id'])) {
            $query->where('project_id', (int) $filters['project_id']);
        }
        if (! empty($filters['status']) && in_array($filters['status'], TaskStatus::values(), true)) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['tag_id'])) {
            $tagId = (int) $filters['tag_id'];
            $query->whereHas('tags', fn ($q) => $q->where('tags.id', $tagId));
        }

        /** @var Collection<int, Task> $tasks */
        $tasks = $query->orderBy('scheduled_start_time')->orderBy('priority')->orderBy('id')->get();

        // Chuẩn bị sự kiện dự kiến của Recurring Rules chưa sinh thành instance trong khoảng hiển thị
        $existingKeys = $tasks
            ->whereNotNull('recurring_rule_id')
            ->mapWithKeys(fn (Task $t): array => [$t->recurring_rule_id.':'.$t->occurrence_key => true])
            ->all();

        $projectedRecurring = [];
        $activeRules = RecurringRule::query()
            ->where('user_id', $user->id)
            ->where('is_paused', false)
            ->get();

        $todayStr = DateTimeHelper::todayInApp();
        $cursor = $rangeStart;
        while ($cursor->toDateString() <= $endStr) {
            $dStr = $cursor->toDateString();
            if ($dStr >= $todayStr) {
                foreach ($activeRules as $rule) {
                    if (! isset($existingKeys[$rule->id.':'.$dStr]) && $this->recurrenceService->matchesDate($rule, $cursor, $user)) {
                        $projectedRecurring[$dStr][] = $rule;
                    }
                }
            }
            $cursor = $cursor->addDay();
        }

        $eventsByDate = [];
        foreach ($tasks as $task) {
            if ($task->scheduled_date !== null) {
                $dStr = $task->scheduled_date->toDateString();
                if ($dStr >= $startStr && $dStr <= $endStr) {
                    $eventsByDate[$dStr]['scheduled'][] = $task;
                }
            }

            if ($task->deadline !== null) {
                $dlLocal = DateTimeHelper::toAppTimezone($task->deadline);
                if ($dlLocal !== null) {
                    $dlStr = $dlLocal->toDateString();
                    if ($dlStr >= $startStr && $dlStr <= $endStr) {
                        $eventsByDate[$dlStr]['deadlines'][] = $task;
                    }
                }
            }
        }

        return [
            'mode' => $mode,
            'anchor' => $anchor,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'tasks' => $tasks,
            'eventsByDate' => $eventsByDate,
            'projectedRecurring' => $projectedRecurring,
        ];
    }
}
