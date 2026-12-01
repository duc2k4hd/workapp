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
