<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        $query = User::query()
            ->withCount(['tasks', 'projects'])
            ->when($keyword !== '', function ($q) use ($keyword): void {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword);
                $pattern = "%{$escaped}%";
                $q->where(function ($sub) use ($pattern): void {
                    $sub->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("notification_email LIKE ? ESCAPE '!'", [$pattern]);
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'locked', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('id');

        $users = $query->paginate(25)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'keyword' => $keyword,
            'status' => $status,
            'totalUsers' => User::query()->count(),
            'activeUsers' => User::query()->where('is_active', true)->count(),
            'lockedUsers' => User::query()->where('is_active', false)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $minLength = (int) config('workapp.auth.min_password_length', 10);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'notification_email' => ['nullable', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', "min:{$minLength}", 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'email.required' => 'Vui lòng nhập địa chỉ email.',
            'email.unique' => 'Email này đã tồn tại trong hệ thống.',
            'password.min' => "Mật khẩu phải có ít nhất {$minLength} ký tự.",
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        DB::transaction(function () use ($data): void {
            $user = User::query()->create([
                'name' => trim((string) $data['name']),
                'email' => strtolower(trim((string) $data['email'])),
                'notification_email' => ! empty($data['notification_email']) ? strtolower(trim((string) $data['notification_email'])) : null,
                'password' => Hash::make((string) $data['password']),
                'is_active' => ! array_key_exists('is_active', $data) || (bool) $data['is_active'],
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->getOrCreateSetting();
            $user->getOrCreateNotificationPreference();
        });

        return back()->with('status', 'Đã tạo tài khoản người dùng mới.');
    }

    public function update(Request $request, User $managedUser): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:191', Rule::unique('users', 'email')->ignore($managedUser->id)],
            'notification_email' => ['nullable', 'string', 'email', 'max:191'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'email.unique' => 'Email này đã được sử dụng bởi tài khoản khác.',
        ]);

        $newActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $managedUser->is_active;
        if ($managedUser->id === $request->user()->id && ! $newActive) {
            return back()->withErrors(['user' => 'Không thể tự khóa tài khoản quản trị đang đăng nhập.']);
        }

        if ($managedUser->id === $request->user()->id && strtolower(trim((string) $data['email'])) !== strtolower((string) $managedUser->email)) {
            return back()->withErrors(['user' => 'Không thể tự đổi email của tài khoản Super Admin đang đăng nhập tại đây.']);
        }

        $managedUser->update([
            'name' => trim((string) $data['name']),
            'email' => strtolower(trim((string) $data['email'])),
            'notification_email' => ! empty($data['notification_email']) ? strtolower(trim((string) $data['notification_email'])) : null,
            'is_active' => $newActive,
        ]);

        if (! $newActive) {
            $this->revokeUserSessions($managedUser);
        }

        return back()->with('status', "Đã cập nhật thông tin tài khoản {$managedUser->email}.");
    }

    public function updatePassword(Request $request, User $managedUser): RedirectResponse
    {
        $minLength = (int) config('workapp.auth.min_password_length', 10);

        $data = $request->validate([
            'password' => ['required', 'string', "min:{$minLength}", 'confirmed'],
        ], [
            'password.min' => "Mật khẩu mới phải có ít nhất {$minLength} ký tự.",
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
        ]);

        $managedUser->update([
            'password' => Hash::make((string) $data['password']),
        ]);

        if ($managedUser->id !== $request->user()->id) {
            $this->revokeUserSessions($managedUser);
        }

        return back()->with('status', "Đã đặt lại mật khẩu cho {$managedUser->email}.");
    }

    public function toggleActive(Request $request, User $managedUser): RedirectResponse
    {
        if ($managedUser->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Không thể tự khóa tài khoản quản trị đang đăng nhập.']);
        }

        $nextState = ! $managedUser->is_active;
        $managedUser->update(['is_active' => $nextState]);

        if (! $nextState) {
            $this->revokeUserSessions($managedUser);
        }

        $label = $nextState ? 'mở khóa' : 'khóa';

        return back()->with('status', "Đã {$label} tài khoản {$managedUser->email}.");
    }

    public function destroySessions(Request $request, User $managedUser): RedirectResponse
    {
        if ($managedUser->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Để đăng xuất phiên hiện tại, vui lòng dùng nút Đăng xuất.']);
        }

        $this->revokeUserSessions($managedUser);

        return back()->with('status', "Đã thu hồi toàn bộ phiên đăng nhập của {$managedUser->email}.");
    }

    public function destroy(Request $request, User $managedUser): RedirectResponse
    {
        if ($managedUser->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Không thể tự xóa tài khoản quản trị đang đăng nhập.']);
        }

        $email = $managedUser->email;

        DB::transaction(function () use ($managedUser): void {
            if (! empty($managedUser->avatar_path) && Storage::disk('public')->exists($managedUser->avatar_path)) {
                Storage::disk('public')->delete($managedUser->avatar_path);
            }

            TaskAttachment::withTrashed()
                ->where('user_id', $managedUser->id)
                ->get()
                ->each(function (TaskAttachment $attachment): void {
                    if (Storage::disk($attachment->disk)->exists($attachment->path)) {
                        Storage::disk($attachment->disk)->delete($attachment->path);
                    }
                    $attachment->forceDelete();
                });

            DB::table('tasks')->where('user_id', $managedUser->id)->update(['parent_id' => null]);
            DB::table('sessions')->where('user_id', $managedUser->id)->delete();
            DB::table('notifications')
                ->where('notifiable_type', $managedUser->getMorphClass())
                ->where('notifiable_id', $managedUser->id)
                ->delete();

            $managedUser->delete();
        });

        Cache::forget("workapp:shell_projects:{$managedUser->id}");
        Cache::forget("workapp:unread_notifications:{$managedUser->id}");

        return back()->with('status', "Đã xóa hoàn toàn tài khoản {$email} và dữ liệu liên quan.");
    }

    private function revokeUserSessions(User $managedUser): void
    {
        DB::table('sessions')->where('user_id', $managedUser->id)->delete();
        $managedUser->forceFill(['remember_token' => null])->save();
    }
}
