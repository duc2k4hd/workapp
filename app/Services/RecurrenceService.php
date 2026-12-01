<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\DailyPlanTaskSource;
use App\Enums\RecurrenceFrequency;
use App\Enums\TaskStatus;
use App\Models\DailyPlan;
use App\Models\RecurringRule;
use App\Models\Task;
use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class RecurrenceService
{
    public function __construct(
        private readonly DailyPlanService $dailyPlanService,
        private readonly ActivityLogService $activityLog,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRule(User $user, array $data): RecurringRule
    {
        return RecurringRule::query()->create([
            'user_id' => $user->id,
            'project_id' => $data['project_id'] ?? null,
            'goal_id' => $data['goal_id'] ?? null,
            'title' => trim((string) $data['title']),
            'description' => $data['description'] ?? null,
            'priority' => $data['priority'] ?? $user->getOrCreateSetting()->default_task_priority->value,
            'estimated_minutes' => $data['estimated_minutes'] ?? null,
            'frequency' => $data['frequency'],
            'interval_value' => max(1, (int) ($data['interval_value'] ?? 1)),
            'days_of_week' => $data['days_of_week'] ?? null,
            'day_of_month' => $data['day_of_month'] ?? null,
            'month_of_year' => $data['month_of_year'] ?? null,
            'month_end_policy' => $data['month_end_policy'] ?? 'last_day',
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
            'max_occurrences' => $data['max_occurrences'] ?? null,
            'skip_if_previous_incomplete' => (bool) ($data['skip_if_previous_incomplete'] ?? false),
            'is_paused' => (bool) ($data['is_paused'] ?? false),
            'auto_rollover' => array_key_exists('auto_rollover', $data) ? (bool) $data['auto_rollover'] : true,
        ]);
    }

    /**
     * Sửa quy tắc lặp. Tuyệt đối không sửa đè các instance đã hoàn thành hoặc đã hủy.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateRule(RecurringRule $rule, array $data, string $scope = 'from_now', ?CarbonImmutable $todayApp = null): RecurringRule
    {
        $todayStr = ($todayApp ?? CarbonImmutable::now((string) config('workapp.timezone', 'Asia/Ho_Chi_Minh')))->toDateString();

        return DB::transaction(function () use ($rule, $data, $scope, $todayStr): RecurringRule {
            $updates = [];
            foreach ([
                'title', 'description', 'project_id', 'goal_id', 'priority', 'estimated_minutes',
                'frequency', 'interval_value', 'days_of_week', 'day_of_month', 'month_of_year',
                'month_end_policy', 'start_date', 'end_date', 'max_occurrences',
                'skip_if_previous_incomplete', 'is_paused', 'auto_rollover',
            ] as $field) {
                if (array_key_exists($field, $data)) {
                    $updates[$field] = $field === 'title' ? trim((string) $data[$field]) : $data[$field];
                }
            }

            if ($updates !== []) {
                $rule->update($updates);
            }

            if ($scope === 'from_now') {
                $futureTasks = $rule->tasks();
                DateTimeHelper::whereDateBound($futureTasks, 'scheduled_date', '>=', $todayStr);
                $futureTasks
                    ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value])
                    ->update([
                        'title' => $rule->title,
                        'description' => $rule->description,
                        'priority' => $rule->priority->value,
                        'project_id' => $rule->project_id,
                        'goal_id' => $rule->goal_id,
                        'estimated_minutes' => $rule->estimated_minutes,
                        'auto_rollover' => $rule->auto_rollover,
                    ]);
            }

            return $rule->fresh();
        });
    }

    /**
     * Kiểm tra quy tắc có khớp ngày dương lịch được truyền vào hay không.
     */
    public function matchesDate(RecurringRule $rule, CarbonImmutable $date, ?User $user = null): bool
    {
        if ($rule->is_paused) {
            return false;
        }

        $dateStr = $date->toDateString();
        $start = CarbonImmutable::parse($rule->start_date->toDateString());

        if ($dateStr < $start->toDateString()) {
            return false;
        }

        if ($rule->end_date !== null && $dateStr > $rule->end_date->toDateString()) {
            return false;
        }

        $interval = max(1, (int) $rule->interval_value);

        return match ($rule->frequency) {
            RecurrenceFrequency::Daily => ((int) $start->diffInDays($date)) % 1 === 0,
            RecurrenceFrequency::CustomDays => ((int) $start->diffInDays($date)) % $interval === 0,
            RecurrenceFrequency::Weekdays => $this->matchesWeekdays($date, $user ?? $rule->user),
            RecurrenceFrequency::Weekly => $this->matchesWeekly($rule, $start, $date, 1),
            RecurrenceFrequency::CustomWeeks => $this->matchesWeekly($rule, $start, $date, $interval),
            RecurrenceFrequency::Monthly => $this->matchesMonthly($rule, $start, $date, 1),
            RecurrenceFrequency::CustomMonths => $this->matchesMonthly($rule, $start, $date, $interval),
            RecurrenceFrequency::LastDayOfMonth => $this->matchesLastDayOfMonth($start, $date, $interval),
            RecurrenceFrequency::Yearly => $this->matchesYearly($rule, $start, $date, $interval),
        };
    }

    /**
     * Sinh instance cho một ngày cụ thể. An toàn idempotent qua UNIQUE(recurring_rule_id, occurrence_key).
     */
    public function generateForDate(RecurringRule $rule, CarbonImmutable $date, bool $dryRun = false): ?Task
    {
        $rule->loadMissing('user');
        if (! $this->matchesDate($rule, $date, $rule->user)) {
            return null;
        }

        $dateStr = $date->toDateString();

        return DB::transaction(function () use ($rule, $dateStr, $dryRun): ?Task {
            /** @var RecurringRule $lockedRule */
            $lockedRule = RecurringRule::query()->whereKey($rule->id)->lockForUpdate()->first();
            if ($lockedRule === null || $lockedRule->is_paused || $lockedRule->trashed()) {
                return null;
            }

            if ($lockedRule->max_occurrences !== null && $lockedRule->generated_count >= $lockedRule->max_occurrences) {
                return null;
            }

            $exists = Task::withTrashed()
                ->where('recurring_rule_id', $lockedRule->id)
                ->where('occurrence_key', $dateStr)
                ->exists();

            if ($exists) {
                return null;
            }

            if ($lockedRule->skip_if_previous_incomplete) {
                $prevQuery = Task::query()
                    ->where('recurring_rule_id', $lockedRule->id)
                    ->whereIn('status', [TaskStatus::Pending->value, TaskStatus::InProgress->value, TaskStatus::OnHold->value]);
                DateTimeHelper::whereDateLessThan($prevQuery, 'scheduled_date', $dateStr);
                $hasIncompletePrevious = $prevQuery->exists();

                if ($hasIncompletePrevious) {
                    return null;
                }
            }

            if ($dryRun) {
                return new Task(['title' => $lockedRule->title]);
            }

            $setting = $lockedRule->user->getOrCreateSetting();

            try {
                $task = Task::query()->create([
                    'user_id' => $lockedRule->user_id,
                    'project_id' => $lockedRule->project_id,
                    'goal_id' => $lockedRule->goal_id,
                    'recurring_rule_id' => $lockedRule->id,
                    'occurrence_key' => $dateStr,
                    'title' => $lockedRule->title,
                    'description' => $lockedRule->description,
                    'status' => $setting->default_task_status->value,
                    'priority' => $lockedRule->priority->value,
                    'scheduled_date' => $dateStr,
                    'original_scheduled_date' => $dateStr,
                    'estimated_minutes' => $lockedRule->estimated_minutes,
                    'auto_rollover' => $lockedRule->auto_rollover,
                ]);
            } catch (UniqueConstraintViolationException) {
                return null;
            }

            $lockedRule->increment('generated_count');
            $lockedRule->update(['last_generated_date' => $dateStr]);

            $dailyPlanQuery = DailyPlan::query()->where('user_id', $lockedRule->user_id);
            DateTimeHelper::whereDateEquals($dailyPlanQuery, 'planned_date', $dateStr);
            $dailyPlan = $dailyPlanQuery->first();

            if ($dailyPlan !== null && ! $dailyPlan->isClosed()) {
                $this->dailyPlanService->addExistingTask(
                    $lockedRule->user,
                    $dailyPlan,
                    $task,
                    DailyPlanTaskSource::Recurring,
                    false
                );
            }

            $this->activityLog->record($lockedRule->user_id, $task, 'task.recurring_generated', null, [
                'recurring_rule_id' => $lockedRule->id,
                'occurrence_key' => $dateStr,
            ], 'system');

            return $task;
        });
    }

    /**
     * Sinh các công việc định kỳ đến hạn cho toàn bộ quy tắc đang hoạt động trên một ngày hoặc khoảng ngày (downtime).
     *
     * @return array{processed: int, skipped: int, failed: int}
     */
    public function generateAllForDateRange(CarbonImmutable $fromDate, CarbonImmutable $toDate, bool $dryRun = false): array
    {
        $processed = 0;
        $skipped = 0;
        $failed = 0;

        RecurringRule::query()
            ->where('is_paused', false)
            ->orderBy('id')
            ->chunkById(100, function ($rules) use ($fromDate, $toDate, $dryRun, &$processed, &$skipped, &$failed): void {
                foreach ($rules as $rule) {
                    $cursor = $fromDate;
                    while ($cursor->toDateString() <= $toDate->toDateString()) {
                        try {
                            $created = $this->generateForDate($rule, $cursor, $dryRun);
                            if ($created !== null) {
                                $processed++;
                            } else {
                                $skipped++;
                            }
                        } catch (\Throwable) {
                            $failed++;
                        }
                        $cursor = $cursor->addDay();
                    }
                }
            });

        return [
            'processed' => $processed,
            'skipped' => $skipped,
            'failed' => $failed,
        ];
    }

    private function matchesWeekdays(CarbonImmutable $date, User $user): bool
    {
        $workingDays = $user->getOrCreateSetting()->effectiveWorkingDays();

        return in_array($date->dayOfWeekIso, $workingDays, true);
    }

    private function matchesWeekly(RecurringRule $rule, CarbonImmutable $start, CarbonImmutable $date, int $interval): bool
    {
        $startWeek = $start->startOfWeek(CarbonInterface::MONDAY);
        $dateWeek = $date->startOfWeek(CarbonInterface::MONDAY);
        $weekDiff = (int) $startWeek->diffInWeeks($dateWeek);

        if ($weekDiff < 0 || ($weekDiff % $interval) !== 0) {
            return false;
        }

        $daysOfWeek = $rule->days_of_week;
        if (is_array($daysOfWeek) && $daysOfWeek !== []) {
            return in_array($date->dayOfWeekIso, array_map('intval', $daysOfWeek), true);
        }

        return $date->dayOfWeekIso === $start->dayOfWeekIso;
    }

    private function matchesMonthly(RecurringRule $rule, CarbonImmutable $start, CarbonImmutable $date, int $interval): bool
    {
        $monthsDiff = (($date->year - $start->year) * 12) + ($date->month - $start->month);
        if ($monthsDiff < 0 || ($monthsDiff % $interval) !== 0) {
            return false;
        }

        $targetDay = (int) ($rule->day_of_month ?? $start->day);
        $daysInMonth = $date->daysInMonth;

        if ($targetDay <= $daysInMonth) {
            return $date->day === $targetDay;
        }

        if ($rule->month_end_policy === 'skip') {
            return false;
        }

        return $date->day === $daysInMonth;
    }

    private function matchesLastDayOfMonth(CarbonImmutable $start, CarbonImmutable $date, int $interval): bool
    {
        $monthsDiff = (($date->year - $start->year) * 12) + ($date->month - $start->month);
        if ($monthsDiff < 0 || ($monthsDiff % $interval) !== 0) {
            return false;
        }

        return $date->day === $date->daysInMonth;
    }

    private function matchesYearly(RecurringRule $rule, CarbonImmutable $start, CarbonImmutable $date, int $interval): bool
    {
        $yearDiff = $date->year - $start->year;
        if ($yearDiff < 0 || ($yearDiff % $interval) !== 0) {
            return false;
        }

        $targetMonth = (int) ($rule->month_of_year ?? $start->month);
        if ($date->month !== $targetMonth) {
            return false;
        }

        $targetDay = (int) ($rule->day_of_month ?? $start->day);
        $daysInMonth = $date->daysInMonth;

        if ($targetDay <= $daysInMonth) {
            return $date->day === $targetDay;
        }

        if ($rule->month_end_policy === 'skip') {
            return false;
        }

        return $date->day === $daysInMonth;
    }
}
