<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TimeTrackingService
{
    public function __construct(
        private readonly ActivityLogService $activityLog,
    ) {}

    public function activeEntry(User $user): ?TimeEntry
    {
        return TimeEntry::query()
            ->where('user_id', $user->id)
            ->whereNull('ended_at')
            ->with('task:id,title,project_id')
            ->latest('id')
            ->first();
    }

    public function start(
        User $user,
        ?Task $task = null,
        string $mode = 'timer',
        ?int $pomodoroMinutes = null,
        bool $stopPrevious = false,
    ): TimeEntry {
        if ($task !== null && $task->user_id !== $user->id) {
            throw ValidationException::withMessages(['task_id' => 'Công việc không hợp lệ.']);
        }

        return DB::transaction(function () use ($user, $task, $mode, $pomodoroMinutes, $stopPrevious): TimeEntry {
            $active = TimeEntry::query()
                ->where('user_id', $user->id)
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if ($active !== null) {
                if (! $stopPrevious) {
                    throw ValidationException::withMessages([
                        'timer' => 'Đang có một phiên tính giờ khác hoạt động. Vui lòng kết thúc phiên cũ trước khi bắt đầu phiên mới.',
                    ]);
                }

                $this->stopEntryLocked($user, $active);
            }

            return TimeEntry::query()->create([
                'user_id' => $user->id,
                'task_id' => $task?->id,
                'mode' => $mode,
                'started_at' => now(),
                'accumulated_seconds' => 0,
                'duration_seconds' => 0,
                'pomodoro_minutes' => $mode === 'pomodoro' ? ($pomodoroMinutes ?? 25) : null,
            ]);
        });
    }

    public function pause(User $user, TimeEntry $entry): TimeEntry
    {
        return DB::transaction(function () use ($user, $entry): TimeEntry {
            /** @var TimeEntry $locked */
            $locked = TimeEntry::query()->whereKey($entry->id)->where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            if ($locked->ended_at !== null || $locked->paused_at !== null) {
                return $locked;
            }

            $elapsed = max(0, (int) $locked->started_at->diffInSeconds(now()));
            $locked->update([
                'accumulated_seconds' => $locked->accumulated_seconds + $elapsed,
                'paused_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function resume(User $user, TimeEntry $entry): TimeEntry
    {
        return DB::transaction(function () use ($user, $entry): TimeEntry {
            /** @var TimeEntry $locked */
            $locked = TimeEntry::query()->whereKey($entry->id)->where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            if ($locked->ended_at !== null || $locked->paused_at === null) {
                return $locked;
            }

            $locked->update([
                'started_at' => now(),
                'paused_at' => null,
            ]);

            return $locked->fresh();
        });
    }

    public function stop(User $user, TimeEntry $entry, ?string $note = null): TimeEntry
    {
        return DB::transaction(function () use ($user, $entry, $note): TimeEntry {
            /** @var TimeEntry $locked */
            $locked = TimeEntry::query()->whereKey($entry->id)->where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            return $this->stopEntryLocked($user, $locked, $note);
        });
    }

    /**
     * Nhập thời gian thủ công có kiểm tra hợp lệ và đồng bộ actual_minutes của Task.
     */
    public function createManual(
        User $user,
        ?Task $task,
        CarbonImmutable $startedAtApp,
        CarbonImmutable $endedAtApp,
        ?string $note = null,
    ): TimeEntry {
        if ($endedAtApp->lessThanOrEqualTo($startedAtApp)) {
            throw ValidationException::withMessages([
                'ended_at' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
            ]);
        }

        if ($task !== null && $task->user_id !== $user->id) {
            throw ValidationException::withMessages(['task_id' => 'Công việc không hợp lệ.']);
        }

        $startUtc = $startedAtApp->setTimezone('UTC');
        $endUtc = $endedAtApp->setTimezone('UTC');
        $durationSeconds = max(1, (int) $startUtc->diffInSeconds($endUtc));

        return DB::transaction(function () use ($user, $task, $startUtc, $endUtc, $durationSeconds, $note): TimeEntry {
            $entry = TimeEntry::query()->create([
                'user_id' => $user->id,
                'task_id' => $task?->id,
                'mode' => 'manual',
                'started_at' => $startUtc,
                'ended_at' => $endUtc,
                'accumulated_seconds' => $durationSeconds,
                'duration_seconds' => $durationSeconds,
                'note' => $note,
                'is_manual_edited' => true,
            ]);

            if ($task !== null) {
                $this->recalculateTaskActualMinutes($task);
                $this->activityLog->record($user->id, $task, 'time_entry.manual_created', null, [
                    'duration_seconds' => $durationSeconds,
                ]);
            }

            return $entry;
        });
    }

    public function updateEntry(
        User $user,
        TimeEntry $entry,
        CarbonImmutable $startedAtApp,
        CarbonImmutable $endedAtApp,
        ?string $note = null,
    ): TimeEntry {
        if ($endedAtApp->lessThanOrEqualTo($startedAtApp)) {
            throw ValidationException::withMessages([
                'ended_at' => 'Thời gian kết thúc phải sau thời gian bắt đầu.',
            ]);
        }

        $startUtc = $startedAtApp->setTimezone('UTC');
        $endUtc = $endedAtApp->setTimezone('UTC');
        $durationSeconds = max(1, (int) $startUtc->diffInSeconds($endUtc));

        return DB::transaction(function () use ($user, $entry, $startUtc, $endUtc, $durationSeconds, $note): TimeEntry {
            $oldSeconds = $entry->duration_seconds;

            $entry->update([
                'started_at' => $startUtc,
                'paused_at' => null,
                'ended_at' => $endUtc,
                'accumulated_seconds' => $durationSeconds,
                'duration_seconds' => $durationSeconds,
                'note' => $note,
                'is_manual_edited' => true,
            ]);

            if ($entry->task !== null) {
                $this->recalculateTaskActualMinutes($entry->task);
                $this->activityLog->record($user->id, $entry->task, 'time_entry.edited', [
                    'duration_seconds' => $oldSeconds,
                ], [
                    'duration_seconds' => $durationSeconds,
                ]);
            }

            return $entry->fresh();
        });
    }

    /**
     * Phân bổ thời lượng của một phiên làm việc theo từng ngày (Asia/Ho_Chi_Minh),
     * xử lý chính xác phiên kéo dài qua nửa đêm 00:00.
     *
     * @return array<string, int> Map Y-m-d => số giây thuộc ngày đó
     */
    public function splitDurationByDate(TimeEntry $entry): array
    {
        if ($entry->ended_at === null || $entry->duration_seconds <= 0) {
            return [];
        }

        $tz = DateTimeHelper::appTimezone();
        $startApp = CarbonImmutable::instance($entry->started_at)->setTimezone($tz);
        $endApp = CarbonImmutable::instance($entry->ended_at)->setTimezone($tz);

        if ($endApp->lessThanOrEqualTo($startApp)) {
            return [$startApp->toDateString() => $entry->duration_seconds];
        }

        $startDateStr = $startApp->toDateString();
        $endDateStr = $endApp->toDateString();

        if ($startDateStr === $endDateStr) {
            return [$startDateStr => $entry->duration_seconds];
        }

        $totalSpan = max(1, (int) $startApp->diffInSeconds($endApp));
        $cursor = $startApp;
        $rawBuckets = [];

        while ($cursor->toDateString() < $endDateStr) {
            $nextMidnight = $cursor->addDay()->startOfDay();
            $rawBuckets[$cursor->toDateString()] = max(0, (int) $cursor->diffInSeconds($nextMidnight));
            $cursor = $nextMidnight;
        }
        $rawBuckets[$endDateStr] = max(0, (int) $cursor->diffInSeconds($endApp));

        // Nếu tổng span bằng đúng duration_seconds (phiên liên tục không pause), trả về chính xác từng giây.
        if ($totalSpan === $entry->duration_seconds) {
            return array_filter($rawBuckets, static fn (int $sec): bool => $sec > 0);
        }

        // Nếu có tạm dừng làm duration_seconds < totalSpan, phân bổ theo tỷ lệ giữ nguyên tổng = duration_seconds.
        $allocated = [];
        $remaining = $entry->duration_seconds;
        $keys = array_keys($rawBuckets);
        $lastKey = end($keys);

        foreach ($rawBuckets as $date => $bucketSeconds) {
            if ($date === $lastKey) {
                $allocated[$date] = max(0, $remaining);
            } else {
                $share = (int) round(($bucketSeconds / $totalSpan) * $entry->duration_seconds);
                $share = min($remaining, max(0, $share));
                $allocated[$date] = $share;
                $remaining -= $share;
            }
        }

        return array_filter($allocated, static fn (int $sec): bool => $sec > 0);
    }

    /**
     * Tính tổng số giây làm việc trong một khoảng ngày [fromDate, toDate] theo múi giờ nghiệp vụ.
     *
     * @return array<string, int>
     */
    public function dailyTotalsInRange(User $user, string $fromDate, string $toDate): array
    {
        $tz = DateTimeHelper::appTimezone();
        $fromUtc = CarbonImmutable::parse($fromDate.' 00:00:00', $tz)->subDay()->setTimezone('UTC');
        $toUtc = CarbonImmutable::parse($toDate.' 23:59:59', $tz)->addDay()->setTimezone('UTC');

        $entries = TimeEntry::query()
            ->where('user_id', $user->id)
            ->whereNotNull('ended_at')
            ->where('ended_at', '>=', $fromUtc)
            ->where('started_at', '<=', $toUtc)
            ->get();

        $totals = [];
        foreach ($entries as $entry) {
            foreach ($this->splitDurationByDate($entry) as $dateStr => $seconds) {
                if ($dateStr >= $fromDate && $dateStr <= $toDate) {
                    $totals[$dateStr] = ($totals[$dateStr] ?? 0) + $seconds;
                }
            }
        }

        return $totals;
    }

    public function recalculateTaskActualMinutes(Task $task): void
    {
        $totalSeconds = (int) TimeEntry::query()
            ->where('task_id', $task->id)
            ->whereNotNull('ended_at')
            ->sum('duration_seconds');

        $task->update([
            'actual_minutes' => (int) round($totalSeconds / 60),
        ]);
    }

    private function stopEntryLocked(User $user, TimeEntry $locked, ?string $note = null): TimeEntry
    {
        if ($locked->ended_at !== null) {
            return $locked;
        }

        $now = now();
        $extra = $locked->paused_at === null
            ? max(0, (int) $locked->started_at->diffInSeconds($now))
            : 0;
        $totalSeconds = $locked->accumulated_seconds + $extra;

        $locked->update([
            'ended_at' => $now,
            'paused_at' => null,
            'accumulated_seconds' => $totalSeconds,
            'duration_seconds' => $totalSeconds,
            'note' => $note ?? $locked->note,
        ]);

        if ($locked->task !== null) {
            $this->recalculateTaskActualMinutes($locked->task);
            $this->activityLog->record($user->id, $locked->task, 'time_entry.stopped', null, [
                'duration_seconds' => $totalSeconds,
            ]);
        }

        return $locked->fresh();
    }
}
