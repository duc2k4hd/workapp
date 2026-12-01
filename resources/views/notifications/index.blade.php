@php
    $navTabs = [
        'all' => ['label' => 'Tất Cả Thông Báo', 'href' => route('notifications.index', ['tab' => 'all'])],
        'unread' => ['label' => 'Chưa Đọc ('.$unreadCount.')', 'href' => route('notifications.index', ['tab' => 'unread'])],
        'deliveries' => ['label' => 'Nhật Ký Gửi Email', 'href' => route('notifications.index', ['tab' => 'deliveries'])],
    ];

    $deliveryBadges = [
        'sent' => ['variant' => 'success', 'label' => 'Đã gửi'],
        'pending' => ['variant' => 'warning', 'label' => 'Đang chờ'],
        'processing' => ['variant' => 'primary', 'label' => 'Đang gửi'],
        'failed' => ['variant' => 'danger', 'label' => 'Thất bại'],
        'unknown' => ['variant' => 'warning', 'label' => 'Không rõ trạng thái'],
    ];
@endphp

<x-app-layout pageTitle="Trung Tâm Thông Báo" heading="Trung Tâm Thông Báo">
    <div class="mx-auto max-w-4xl space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-tabs :items="$navTabs" :active="$tab" class="flex-1" />

            @if ($tab !== 'deliveries' && $unreadCount > 0)
                <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                    @csrf
                    <x-button type="submit" variant="secondary" size="sm">Đánh dấu tất cả đã đọc</x-button>
                </form>
            @endif
        </div>

        @if ($tab === 'deliveries')
            @if ($deliveries->isEmpty())
                <x-empty-state icon="mail" title="Chưa có lịch sử gửi email" description="Mọi email nhắc nhở và báo cáo gửi qua hàng đợi sẽ được ghi nhận tại đây." />
            @else
                <div class="overflow-x-auto rounded-[6px] border border-[#E2E8F0] bg-white">
                    <table class="w-full text-left text-[13px]">
                        <thead class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[12px] font-semibold text-[#64748B]">
                            <tr>
                                <th class="px-3.5 py-2.5">Loại</th>
                                <th class="px-3.5 py-2.5">Người nhận</th>
                                <th class="px-3.5 py-2.5">Trạng thái</th>
                                <th class="px-3.5 py-2.5">Thời gian</th>
                                <th class="px-3.5 py-2.5 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            @foreach ($deliveries as $delivery)
                                @php
                                    $badge = $deliveryBadges[$delivery->status] ?? ['variant' => 'neutral', 'label' => $delivery->status];
                                @endphp
                                <tr class="hover:bg-[#F8FAFC]">
                                    <td class="px-3.5 py-2.5">
                                        <p class="font-medium text-[#0F172A]">{{ $delivery->type }}</p>
                                        @if ($delivery->last_error)
                                            <p class="mt-0.5 max-w-xs truncate text-[11.5px] text-[#DC2626]">{{ $delivery->last_error }}</p>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-2.5 text-[#64748B]">{{ $delivery->recipient }}</td>
                                    <td class="px-3.5 py-2.5">
                                        <x-badge :variant="$badge['variant']">{{ $badge['label'] }} ({{ $delivery->attempts }})</x-badge>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-[#64748B]">
                                        {{ \App\Support\DateTimeHelper::formatDateTime($delivery->sent_at ?? $delivery->created_at) }}
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right">
                                        @if (in_array($delivery->status, ['failed', 'unknown'], true))
                                            <form method="POST" action="{{ route('notifications.deliveries.resend', $delivery) }}">
                                                @csrf
                                                <x-button type="submit" variant="secondary" size="sm">Gửi lại</x-button>
                                            </form>
                                        @else
                                            <span class="text-[12px] text-[#94A3B8]">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            @if ($notifications->isEmpty())
                <x-empty-state icon="bell" title="Không có thông báo nào" description="Các nhắc nhở kế hoạch, deadline và báo cáo sẽ xuất hiện ở đây." />
            @else
                <div class="divide-y divide-[#E2E8F0] rounded-[6px] border border-[#E2E8F0] bg-white">
                    @foreach ($notifications as $notification)
                        @php
                            $data = $notification->data ?? [];
                            $isUnread = $notification->read_at === null;
                        @endphp
                        <div class="flex flex-wrap items-start justify-between gap-3 px-4 py-3 {{ $isUnread ? 'bg-blue-50/40' : '' }}">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center gap-2">
                                    @if ($isUnread)
                                        <span class="h-2 w-2 shrink-0 rounded-full bg-[#2563EB]"></span>
                                    @endif
                                    <p class="text-[13.5px] font-semibold text-[#0F172A]">{{ $data['title'] ?? 'Thông báo' }}</p>
                                </div>
                                <p class="text-[13px] text-[#64748B]">{{ $data['body'] ?? '' }}</p>
                                <div class="flex flex-wrap items-center gap-3 text-[11.5px] text-[#64748B]">
                                    <span>{{ \App\Support\DateTimeHelper::formatDateTime($notification->created_at) }}</span>
                                    @if (! empty($data['action_url']))
                                        <a href="{{ url($data['action_url']) }}" class="font-medium text-[#2563EB] hover:underline">Mở liên kết</a>
                                    @endif
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-1.5">
                                @if ($isUnread)
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                        @csrf
                                        <x-button type="submit" variant="secondary" size="sm">Đã đọc</x-button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('notifications.destroy', $notification->id) }}">
                                    @csrf
                                    @method('DELETE')
                                    <x-icon-button type="submit" label="Xóa thông báo" size="sm">
                                        <x-icon name="x" class="h-4 w-4" />
                                    </x-icon-button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($notifications->hasPages())
                    <div>{{ $notifications->links() }}</div>
                @endif
            @endif
        @endif
    </div>
</x-app-layout>
