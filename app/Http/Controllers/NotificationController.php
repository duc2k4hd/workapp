<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\NotificationDelivery;
use App\Services\NotificationDispatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = in_array($request->query('tab'), ['all', 'unread', 'deliveries'], true)
            ? (string) $request->query('tab')
            : 'all';

        $category = $request->query('category');

        $notifications = DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->id)
            ->when($tab === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($category, fn ($q) => $q->where('data->category', $category))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $deliveries = NotificationDelivery::query()
            ->where('user_id', $user->id)
            ->latest()
            ->limit(30)
            ->get();

        $unreadCount = $user->unreadNotifications()->count();

        return view('notifications.index', [
            'notifications' => $notifications,
            'deliveries' => $deliveries,
            'unreadCount' => $unreadCount,
            'tab' => $tab,
            'category' => $category,
        ]);
    }

    public function markRead(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();
        Cache::forget("workapp:unread_notifications:{$request->user()->id}");

        return back()->with('status', 'Đã đánh dấu đã đọc.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        Cache::forget("workapp:unread_notifications:{$request->user()->id}");

        return back()->with('status', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->delete();
        Cache::forget("workapp:unread_notifications:{$request->user()->id}");

        return back()->with('status', 'Đã xóa thông báo.');
    }

    public function resendDelivery(Request $request, NotificationDelivery $delivery): RedirectResponse
    {
        if ($delivery->user_id !== $request->user()->id) {
            abort(403);
        }

        $queued = $this->dispatcher->resendDelivery($delivery);

        return back()->with(
            $queued ? 'status' : 'error',
            $queued ? 'Đã đưa email vào hàng đợi gửi lại.' : 'Email này đang ở trạng thái không thể gửi lại.'
        );
    }
}
