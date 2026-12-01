<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\DailyPlanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\HealthCheckController;
use App\Http\Controllers\MonthlyPlanController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicStorageController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\RecurringRuleController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RolloverController;
use App\Http\Controllers\SavedFilterController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskReminderController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\WeeklyPlanController;
use App\Http\Middleware\EnsureSuperAdminMiddleware;
use App\Http\Middleware\EnsureUserIsActiveMiddleware;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthCheckController::class)->name('health');
Route::get('/storage/{path}', PublicStorageController::class)->where('path', '.*')->name('storage.public');
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');
Route::get('/offline', [PwaController::class, 'offline'])->name('pwa.offline');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware(['auth', EnsureUserIsActiveMiddleware::class])->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/widgets', [DashboardController::class, 'updateWidgets'])->name('dashboard.widgets');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::prefix('daily-plan')->name('daily-plan.')->group(function (): void {
        Route::get('/', [DailyPlanController::class, 'index'])->name('index');
        Route::get('/history', [DailyPlanController::class, 'history'])->name('history');
        Route::post('/ensure', [DailyPlanController::class, 'ensure'])->name('ensure');
        Route::post('/confirm', [DailyPlanController::class, 'confirm'])->name('confirm');
        Route::post('/rest-day', [DailyPlanController::class, 'markRestDay'])->name('rest-day');
        Route::post('/close', [DailyPlanController::class, 'close'])->name('close');
        Route::put('/{dailyPlan}', [DailyPlanController::class, 'update'])->name('update');
        Route::post('/tasks', [DailyPlanController::class, 'addTask'])->name('tasks.add');
        Route::delete('/{dailyPlan}/tasks/{task}', [DailyPlanController::class, 'removeTask'])->name('tasks.remove');
        Route::patch('/{dailyPlan}/tasks/{task}/top-priority', [DailyPlanController::class, 'toggleTopPriority'])->name('tasks.top-priority');
        Route::post('/{dailyPlan}/copy-to', [DailyPlanController::class, 'copyFromDate'])->name('copy-to');
    });

    Route::prefix('weekly-plan')->name('weekly-plan.')->group(function (): void {
        Route::get('/', [WeeklyPlanController::class, 'index'])->name('index');
        Route::post('/ensure', [WeeklyPlanController::class, 'ensure'])->name('ensure');
        Route::post('/confirm', [WeeklyPlanController::class, 'confirm'])->name('confirm');
        Route::put('/{weeklyPlan}', [WeeklyPlanController::class, 'update'])->name('update');
        Route::post('/{weeklyPlan}/close', [WeeklyPlanController::class, 'close'])->name('close');
        Route::post('/tasks', [WeeklyPlanController::class, 'addTask'])->name('tasks.add');
        Route::patch('/{weeklyPlan}/tasks/{task}/assign-date', [WeeklyPlanController::class, 'assignDate'])->name('tasks.assign-date');
        Route::delete('/{weeklyPlan}/tasks/{task}', [WeeklyPlanController::class, 'removeTask'])->name('tasks.remove');
    });

    Route::prefix('monthly-plan')->name('monthly-plan.')->group(function (): void {
        Route::get('/', [MonthlyPlanController::class, 'index'])->name('index');
        Route::post('/ensure', [MonthlyPlanController::class, 'ensure'])->name('ensure');
        Route::post('/confirm', [MonthlyPlanController::class, 'confirm'])->name('confirm');
        Route::put('/{monthlyPlan}', [MonthlyPlanController::class, 'update'])->name('update');
        Route::post('/{monthlyPlan}/close', [MonthlyPlanController::class, 'close'])->name('close');
        Route::post('/tasks', [MonthlyPlanController::class, 'addTask'])->name('tasks.add');
        Route::delete('/{monthlyPlan}/tasks/{task}', [MonthlyPlanController::class, 'removeTask'])->name('tasks.remove');
    });

    Route::prefix('goals')->name('goals.')->group(function (): void {
        Route::get('/', [GoalController::class, 'index'])->name('index');
        Route::post('/', [GoalController::class, 'store'])->name('store');
        Route::get('/{goal}', [GoalController::class, 'show'])->name('show');
        Route::put('/{goal}', [GoalController::class, 'update'])->name('update');
        Route::delete('/{goal}', [GoalController::class, 'destroy'])->name('destroy');
        Route::post('/{goal}/milestones', [GoalController::class, 'storeMilestone'])->name('milestones.store');
        Route::patch('/milestones/{milestone}/toggle', [GoalController::class, 'toggleMilestone'])->name('milestones.toggle');
        Route::delete('/milestones/{milestone}', [GoalController::class, 'destroyMilestone'])->name('milestones.destroy');
        Route::post('/{goal}/tasks', [GoalController::class, 'attachTask'])->name('tasks.attach');
        Route::delete('/{goal}/tasks/{task}', [GoalController::class, 'detachTask'])->name('tasks.detach');
    });

    Route::prefix('recurring-tasks')->name('recurring-tasks.')->group(function (): void {
        Route::get('/', [RecurringRuleController::class, 'index'])->name('index');
        Route::post('/', [RecurringRuleController::class, 'store'])->name('store');
        Route::put('/{recurringRule}', [RecurringRuleController::class, 'update'])->name('update');
        Route::patch('/{recurringRule}/toggle-pause', [RecurringRuleController::class, 'togglePause'])->name('toggle-pause');
        Route::post('/{recurringRule}/generate-now', [RecurringRuleController::class, 'generateNow'])->name('generate-now');
        Route::delete('/{recurringRule}', [RecurringRuleController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('rollover')->name('rollover.')->group(function (): void {
        Route::post('/day', [RolloverController::class, 'rolloverDay'])->name('day');
        Route::post('/tasks/{task}', [RolloverController::class, 'rolloverTask'])->name('task');
        Route::delete('/{rollover}/undo', [RolloverController::class, 'undo'])->name('undo');
    });

    Route::prefix('tasks')->name('tasks.')->group(function (): void {
        Route::get('/', [TaskController::class, 'index'])->name('index');
        Route::post('/', [TaskController::class, 'store'])->name('store');
        Route::post('/bulk', [TaskController::class, 'bulk'])->name('bulk');
        Route::patch('/reorder', [TaskController::class, 'reorder'])->name('reorder');
        Route::post('/{taskId}/restore', [TaskController::class, 'restore'])->name('restore');

        Route::get('/{task}', [TaskController::class, 'show'])->name('show');
        Route::put('/{task}', [TaskController::class, 'update'])->name('update');
        Route::delete('/{task}', [TaskController::class, 'destroy'])->name('destroy');
        Route::post('/{task}/complete', [TaskController::class, 'complete'])->name('complete');
        Route::post('/{task}/reopen', [TaskController::class, 'reopen'])->name('reopen');
        Route::post('/{task}/duplicate', [TaskController::class, 'duplicate'])->name('duplicate');
        Route::post('/{task}/archive', [TaskController::class, 'archive'])->name('archive');
        Route::post('/{task}/unarchive', [TaskController::class, 'unarchive'])->name('unarchive');
        Route::post('/{task}/pin', [TaskController::class, 'togglePin'])->name('pin');

        Route::post('/{task}/checklists', [ChecklistController::class, 'store'])->name('checklists.store');
        Route::patch('/{task}/checklists/reorder', [ChecklistController::class, 'reorder'])->name('checklists.reorder');
        Route::post('/{task}/reminders', [TaskReminderController::class, 'store'])->name('reminders.store');
    });

    Route::delete('/reminders/{reminder}', [TaskReminderController::class, 'destroy'])->name('reminders.destroy');

    Route::prefix('notifications')->name('notifications.')->group(function (): void {
        Route::get('/', [NotificationController::class, 'index'])->name('index');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllRead'])->name('mark-all-read');
        Route::post('/{id}/read', [NotificationController::class, 'markRead'])->name('read');
        Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
        Route::post('/deliveries/{delivery}/resend', [NotificationController::class, 'resendDelivery'])->name('deliveries.resend');
    });

    Route::prefix('calendar')->name('calendar.')->group(function (): void {
        Route::get('/', [CalendarController::class, 'index'])->name('index');
        Route::get('/ics', [CalendarController::class, 'exportIcs'])->name('ics');
        Route::patch('/tasks/{task}/move', [CalendarController::class, 'moveTask'])->name('tasks.move');
    });

    Route::prefix('focus')->name('focus.')->group(function (): void {
        Route::get('/', [TimeEntryController::class, 'index'])->name('index');
    });

    Route::prefix('time-entries')->name('time-entries.')->group(function (): void {
        Route::post('/start', [TimeEntryController::class, 'start'])->name('start');
        Route::post('/manual', [TimeEntryController::class, 'storeManual'])->name('manual');
        Route::post('/{entry}/pause', [TimeEntryController::class, 'pause'])->name('pause');
        Route::post('/{entry}/resume', [TimeEntryController::class, 'resume'])->name('resume');
        Route::post('/{entry}/stop', [TimeEntryController::class, 'stop'])->name('stop');
        Route::put('/{entry}', [TimeEntryController::class, 'update'])->name('update');
        Route::delete('/{entry}', [TimeEntryController::class, 'destroy'])->name('destroy');
    });

    Route::get('/search', [SearchController::class, 'index'])->name('search.index');
    Route::get('/api/search', [SearchController::class, 'api'])->name('search.api');

    Route::prefix('saved-filters')->name('saved-filters.')->group(function (): void {
        Route::post('/', [SavedFilterController::class, 'store'])->name('store');
        Route::delete('/{savedFilter}', [SavedFilterController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('notes')->name('notes.')->group(function (): void {
        Route::get('/', [NoteController::class, 'index'])->name('index');
        Route::post('/', [NoteController::class, 'store'])->name('store');
        Route::put('/{note}', [NoteController::class, 'update'])->name('update');
        Route::patch('/{note}/pin', [NoteController::class, 'togglePin'])->name('pin');
        Route::post('/{note}/convert-task', [NoteController::class, 'convertToTask'])->name('convert-task');
        Route::delete('/{note}', [NoteController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('attachments')->name('attachments.')->group(function (): void {
        Route::post('/', [AttachmentController::class, 'store'])->name('store');
        Route::get('/{attachment}/download', [AttachmentController::class, 'download'])->name('download');
        Route::delete('/{attachment}', [AttachmentController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('reports')->name('reports.')->group(function (): void {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/export', [ReportController::class, 'export'])->name('export');
    });

    Route::prefix('backups')->name('backups.')->group(function (): void {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('/', [BackupController::class, 'store'])->name('store');
        Route::post('/upload-restore', [BackupController::class, 'uploadRestore'])->name('upload-restore');
        Route::get('/{filename}/download', [BackupController::class, 'download'])->name('download');
        Route::post('/{filename}/restore', [BackupController::class, 'restore'])->name('restore');
        Route::delete('/{filename}', [BackupController::class, 'destroy'])->name('destroy');
    });

    Route::middleware(EnsureSuperAdminMiddleware::class)->prefix('admin/users')->name('admin.users.')->group(function (): void {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::put('/{managedUser}', [UserManagementController::class, 'update'])->name('update');
        Route::patch('/{managedUser}/password', [UserManagementController::class, 'updatePassword'])->name('password');
        Route::patch('/{managedUser}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('toggle-active');
        Route::delete('/{managedUser}/sessions', [UserManagementController::class, 'destroySessions'])->name('sessions.destroy');
        Route::delete('/{managedUser}', [UserManagementController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('checklists')->name('checklists.')->group(function (): void {
        Route::put('/{checklist}', [ChecklistController::class, 'update'])->name('update');
        Route::post('/{checklist}/toggle', [ChecklistController::class, 'toggle'])->name('toggle');
        Route::delete('/{checklist}', [ChecklistController::class, 'destroy'])->name('destroy');
        Route::post('/{checklist}/convert-subtask', [ChecklistController::class, 'convertToSubtask'])->name('convert-subtask');
    });

    Route::prefix('projects')->name('projects.')->group(function (): void {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::post('/', [ProjectController::class, 'store'])->name('store');
        Route::get('/{project}', [ProjectController::class, 'show'])->name('show');
        Route::put('/{project}', [ProjectController::class, 'update'])->name('update');
        Route::post('/{project}/archive', [ProjectController::class, 'archive'])->name('archive');
        Route::delete('/{project}', [ProjectController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('tags')->name('tags.')->group(function (): void {
        Route::post('/', [TagController::class, 'store'])->name('store');
        Route::delete('/{tag}', [TagController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('trash')->name('trash.')->group(function (): void {
        Route::get('/', [TrashController::class, 'index'])->name('index');
        Route::post('/tasks/bulk-restore', [TrashController::class, 'bulkRestoreTasks'])->name('tasks.bulk-restore');
        Route::post('/tasks/{taskId}/restore', [TrashController::class, 'restoreTask'])->name('tasks.restore');
        Route::delete('/tasks/{taskId}', [TrashController::class, 'forceDeleteTask'])->name('tasks.force-delete');
        Route::post('/projects/{projectId}/restore', [TrashController::class, 'restoreProject'])->name('projects.restore');
        Route::delete('/projects/{projectId}', [TrashController::class, 'forceDeleteProject'])->name('projects.force-delete');
    });

    Route::prefix('settings')->name('settings.')->group(function (): void {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/profile', [SettingsController::class, 'updateProfile'])->name('profile.update');
        Route::put('/password', [SettingsController::class, 'updatePassword'])->name('password.update');
        Route::delete('/sessions', [SettingsController::class, 'destroyOtherSessions'])->name('sessions.destroy');
        Route::put('/work', [SettingsController::class, 'updateWork'])->name('work.update');
        Route::put('/notifications', [SettingsController::class, 'updateNotifications'])->name('notifications.update');
        Route::post('/notifications/test-email', [SettingsController::class, 'sendTestEmail'])->name('notifications.test-email');
        Route::put('/appearance', [SettingsController::class, 'updateAppearance'])->name('appearance.update');
        Route::put('/branding', [SettingsController::class, 'updateBranding'])->name('branding.update');
        Route::delete('/branding', [SettingsController::class, 'resetBranding'])->name('branding.reset');
        Route::post('/clear-cache', [SettingsController::class, 'clearUserCache'])->name('cache.clear');
        Route::patch('/sidebar', [SettingsController::class, 'toggleSidebar'])->name('sidebar.toggle');
    });
});
