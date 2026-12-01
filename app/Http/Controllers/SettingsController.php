<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Http\Requests\Settings\UpdateAppearanceSettingsRequest;
use App\Http\Requests\Settings\UpdateNotificationSettingsRequest;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Http\Requests\Settings\UpdateWorkSettingsRequest;
use App\Services\BrandingService;
use App\Services\NotificationDispatcher;
use App\Support\BrandingConfig;
use App\Support\DateTimeHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $setting = $user->getOrCreateSetting();

        $allowedTabs = ['account', 'security', 'work', 'notifications', 'appearance'];
        $activeTab = in_array($request->query('tab'), $allowedTabs, true)
            ? (string) $request->query('tab')
            : 'account';

        return view('settings.index', [
            'user' => $user,
            'setting' => $setting,
            'notificationPref' => $user->getOrCreateNotificationPreference(),
            'activeTab' => $activeTab,
            'sessions' => $this->activeSessions($request),
            'taskStatuses' => [TaskStatus::Pending, TaskStatus::InProgress],
            'taskPriorities' => TaskPriority::cases(),
            'branding' => BrandingConfig::all(),
            'landingRoutes' => [
                'dashboard' => 'Tổng Quan (Dashboard)',
                'daily-plan.index' => 'Kế Hoạch Ngày',
                'tasks.index' => 'Danh Sách Công Việc',
                'calendar.index' => 'Lịch Công Việc',
                'focus.index' => 'Focus & Tính Giờ',
                'reports.index' => 'Báo Cáo Hiệu Suất',
            ],
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $avatarPath = $user->avatar_path;

        if ($request->boolean('remove_avatar') && $avatarPath !== null) {
            $this->deleteOldAvatar($avatarPath);
            $avatarPath = null;
        }

        if ($request->hasFile('avatar')) {
            if ($avatarPath !== null) {
                $this->deleteOldAvatar($avatarPath);
            }
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }

        $user->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'notification_email' => $validated['notification_email'] ?? null,
            'avatar_path' => $avatarPath,
        ])->save();

        return redirect()->route('settings.index', ['tab' => 'account'])
            ->with('status', 'Đã cập nhật thông tin tài khoản.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        return redirect()->route('settings.index', ['tab' => 'security'])
            ->with('status', 'Đã đổi mật khẩu thành công.');
    }

    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
        ], [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại để xác nhận.',
            'current_password.current_password' => 'Mật khẩu hiện tại không chính xác.',
        ]);

        Auth::logoutOtherDevices($request->string('current_password')->toString());

        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $request->user()->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return redirect()->route('settings.index', ['tab' => 'security'])
            ->with('status', 'Đã đăng xuất toàn bộ các thiết bị khác.');
    }

    public function updateWork(UpdateWorkSettingsRequest $request): RedirectResponse
    {
        $setting = $request->user()->getOrCreateSetting();
        $validated = $request->validated();

        $setting->update([
            'default_task_status' => $validated['default_task_status'],
            'default_task_priority' => $validated['default_task_priority'],
            'auto_rollover_enabled' => $request->boolean('auto_rollover_enabled'),
            'rollover_on_weekends' => $request->boolean('rollover_on_weekends'),
            'working_days' => array_values(array_map('intval', $validated['working_days'])),
            'auto_complete_parent' => $request->boolean('auto_complete_parent'),
            'default_estimated_minutes' => $validated['default_estimated_minutes'] ?? null,
            'week_start_day' => (int) $validated['week_start_day'],
            'trash_retention_days' => (int) $validated['trash_retention_days'],
        ]);

        return redirect()->route('settings.index', ['tab' => 'work'])
            ->with('status', 'Đã lưu cài đặt công việc.');
    }

    public function updateNotifications(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        $user = $request->user();
        $setting = $user->getOrCreateSetting();
        $pref = $user->getOrCreateNotificationPreference();
        $validated = $request->validated();

        $setting->update([
            'email_notifications_enabled' => $request->boolean('email_notifications_enabled'),
            'daily_plan_reminder_enabled' => $request->boolean('daily_plan_reminder_enabled'),
            'daily_plan_reminder_time' => $validated['daily_plan_reminder_time'],
            'daily_incomplete_report_enabled' => $request->boolean('daily_incomplete_report_enabled'),
            'daily_incomplete_report_time' => $validated['daily_incomplete_report_time'],
        ]);

        $pref->update([
            'deadline_reminder_enabled' => $request->boolean('deadline_reminder_enabled'),
            'deadline_reminder_minutes_before' => (int) ($validated['deadline_reminder_minutes_before'] ?? 60),
            'overdue_reminder_enabled' => $request->boolean('overdue_reminder_enabled'),
            'repeated_rollover_alert_enabled' => $request->boolean('repeated_rollover_alert_enabled'),
            'weekly_report_enabled' => $request->boolean('weekly_report_enabled'),
            'monthly_report_enabled' => $request->boolean('monthly_report_enabled'),
        ]);

        return redirect()->route('settings.index', ['tab' => 'notifications'])
            ->with('status', 'Đã lưu cài đặt thông báo.');
    }

    public function sendTestEmail(Request $request, NotificationDispatcher $dispatcher): RedirectResponse
    {
        $dispatcher->sendTestEmail($request->user());

        return redirect()->route('settings.index', ['tab' => 'notifications'])
            ->with('status', 'Đã đưa email thử nghiệm vào hàng đợi gửi.');
    }

    public function updateAppearance(UpdateAppearanceSettingsRequest $request): RedirectResponse
    {
        $setting = $request->user()->getOrCreateSetting();
        $validated = $request->validated();

        $setting->update([
            'density_mode' => $validated['density_mode'],
            'sidebar_collapsed' => $request->boolean('sidebar_collapsed'),
            'default_view' => $validated['default_view'],
            'default_landing_route' => $validated['default_landing_route'] ?? $setting->default_landing_route ?? 'dashboard',
        ]);

        return redirect()->route('settings.index', ['tab' => 'appearance'])
            ->with('status', 'Đã lưu cài đặt giao diện.');
    }

    public function updateBranding(Request $request, BrandingService $brandingService): RedirectResponse
    {
        $maxKb = (int) config('workapp.upload.max_avatar_size_kb', 2048);

        $data = $request->validate([
            'brand_name' => ['required', 'string', 'max:60'],
            'site_title' => ['required', 'string', 'max:160'],
            'theme_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', "max:{$maxKb}"],
        ], [
            'brand_name.required' => 'Vui lòng nhập tên thương hiệu.',
            'site_title.required' => 'Vui lòng nhập tiêu đề website.',
            'theme_color.regex' => 'Mã màu chủ đạo phải đúng định dạng hex (ví dụ #2563EB).',
            'favicon.mimes' => 'Favicon chỉ hỗ trợ định dạng PNG, JPG hoặc WebP.',
        ]);

        $brandingService->update($data, $request->file('favicon'));

        return redirect()->route('settings.index', ['tab' => 'appearance'])
            ->with('status', 'Đã cập nhật thương hiệu và favicon.');
    }

    public function resetBranding(BrandingService $brandingService): RedirectResponse
    {
        $brandingService->reset();

        return redirect()->route('settings.index', ['tab' => 'appearance'])
            ->with('status', 'Đã khôi phục thương hiệu và favicon mặc định.');
    }

    public function clearUserCache(Request $request): RedirectResponse
    {
        $userId = (int) $request->user()->id;
        Cache::forget("workapp:shell_projects:{$userId}");
        Cache::forget("workapp:unread_notifications:{$userId}");
        BrandingConfig::clearCache();

        return redirect()->route('settings.index', ['tab' => 'appearance'])
            ->with('status', 'Đã làm mới bộ nhớ đệm giao diện.');
    }

    public function toggleSidebar(Request $request): JsonResponse
    {
        $setting = $request->user()->getOrCreateSetting();
        $collapsed = $request->boolean('collapsed', ! $setting->sidebar_collapsed);
        $setting->update(['sidebar_collapsed' => $collapsed]);

        return response()->json([
            'collapsed' => $setting->sidebar_collapsed,
        ]);
    }

    private function deleteOldAvatar(string $path): void
    {
        if (str_starts_with($path, 'avatars/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * @return Collection<int, object>
     */
    private function activeSessions(Request $request): Collection
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        $currentId = $request->session()->getId();

        return DB::table((string) config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function (object $session) use ($currentId): object {
                return (object) [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address ?? 'Không rõ',
                    'user_agent' => Str::limit((string) ($session->user_agent ?? 'Trình duyệt không xác định'), 90),
                    'is_current' => $session->id === $currentId,
                    'last_active' => DateTimeHelper::formatDateTime(date('Y-m-d H:i:s', (int) $session->last_activity)),
                ];
            });
    }
}
