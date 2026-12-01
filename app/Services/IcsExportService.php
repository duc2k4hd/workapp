<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Support\AppUrl;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;

class IcsExportService
{
    /**
     * Xuất danh sách công việc có lịch trong khoảng ngày dưới định dạng iCalendar (RFC 5545).
     */
    public function exportForUser(User $user, string $fromDate, string $toDate): string
    {
        $tasksQuery = Task::query()
            ->where('user_id', $user->id)
            ->notArchived();
        DateTimeHelper::whereDateBetween($tasksQuery, 'scheduled_date', $fromDate, $toDate);

        $tasks = $tasksQuery
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_start_time')
            ->get(['id', 'title', 'description', 'status', 'scheduled_date', 'scheduled_start_time', 'scheduled_end_time', 'estimated_minutes']);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Work App//workapp.id.vn//VI',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:Work App',
            'X-WR-TIMEZONE:'.DateTimeHelper::appTimezone(),
        ];

        $dtStamp = CarbonImmutable::now('UTC')->format('Ymd\THis\Z');

        foreach ($tasks as $task) {
            $dateStr = $task->scheduled_date?->toDateString();
            if ($dateStr === null) {
                continue;
            }

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:workapp-task-'.$task->id.'@workapp.id.vn';
            $lines[] = 'DTSTAMP:'.$dtStamp;

            if ($task->scheduled_start_time !== null) {
                $startLocal = CarbonImmutable::parse($dateStr.' '.$task->scheduled_start_time, DateTimeHelper::appTimezone());
                $endLocal = $task->scheduled_end_time !== null
                    ? CarbonImmutable::parse($dateStr.' '.$task->scheduled_end_time, DateTimeHelper::appTimezone())
                    : $startLocal->addMinutes($task->estimated_minutes ?? 60);

                $lines[] = 'DTSTART:'.$startLocal->setTimezone('UTC')->format('Ymd\THis\Z');
                $lines[] = 'DTEND:'.$endLocal->setTimezone('UTC')->format('Ymd\THis\Z');
            } else {
                $dayStart = CarbonImmutable::parse($dateStr);
                $lines[] = 'DTSTART;VALUE=DATE:'.$dayStart->format('Ymd');
                $lines[] = 'DTEND;VALUE=DATE:'.$dayStart->addDay()->format('Ymd');
            }

            $lines[] = 'SUMMARY:'.$this->escapeText($task->title);
            if ($task->description) {
                $lines[] = 'DESCRIPTION:'.$this->escapeText($task->description);
            }
            $lines[] = 'URL:'.AppUrl::to('/tasks?task='.$task->id);
            $lines[] = 'STATUS:'.($task->status->isTerminal() ? 'COMPLETED' : 'CONFIRMED');
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines)."\r\n";
    }

    private function escapeText(string $value): string
    {
        $value = str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $value);

        return trim($value);
    }
}
