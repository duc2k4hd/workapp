<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$appTimezone = (string) config('workapp.timezone', 'Asia/Ho_Chi_Minh');

Schedule::command('workapp:rollover-tasks')
    ->dailyAt('00:00')
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:generate-recurring-tasks')
    ->dailyAt('00:05')
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:reconcile-daily-plans')
    ->everyTenMinutes()
    ->timezone($appTimezone)
    ->withoutOverlapping();

// Dispatcher động mỗi phút để tôn trọng giờ nhắc thay đổi trong Settings
Schedule::command('workapp:send-daily-plan-reminders')
    ->everyMinute()
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:send-daily-incomplete-reports')
    ->everyMinute()
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:process-reminders')
    ->everyMinute()
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:reconcile-notifications')
    ->everyFiveMinutes()
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:send-weekly-reports')
    ->weeklyOn(0, '22:15')
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:send-monthly-reports')
    ->monthlyOn(1, '00:15')
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:cleanup-temp-files')
    ->dailyAt('03:30')
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:cleanup-trash')
    ->dailyAt('03:45')
    ->timezone($appTimezone)
    ->withoutOverlapping();

Schedule::command('workapp:backup')
    ->dailyAt('04:00')
    ->timezone($appTimezone)
    ->withoutOverlapping();
