<x-app-layout pageTitle="Lịch Sử Kế Hoạch" heading="Lịch Sử Kế Hoạch Ngày">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-[13px] text-[#64748B]">Theo dõi lịch sử xác nhận, tổng kết và tỷ lệ hoàn thành từng ngày.</p>
            <a href="{{ route('daily-plan.index') }}"
               class="inline-flex h-9 items-center rounded-[6px] bg-[#2563EB] px-3 text-[13px] font-medium text-white hover:bg-[#1D4ED8]">
                Mở kế hoạch hôm nay
            </a>
        </div>

        @if ($planRows->isEmpty())
            <x-empty-state icon="calendar-days" title="Chưa có lịch sử kế hoạch" description="Hãy tạo và xác nhận kế hoạch cho ngày hôm nay." />
        @else
            <div class="overflow-x-auto rounded-[6px] border border-[#E2E8F0] bg-white">
                <table class="w-full text-left text-[13px]">
                    <thead class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[12px] font-semibold text-[#64748B]">
                        <tr>
                            <th class="px-3.5 py-2.5">Ngày</th>
                            <th class="px-3.5 py-2.5">Trạng thái</th>
                            <th class="px-3.5 py-2.5">Mục tiêu chính</th>
                            <th class="px-3.5 py-2.5">Hoàn thành</th>
                            <th class="px-3.5 py-2.5">Phát sinh / Chuyển</th>
                            <th class="px-3.5 py-2.5">Tỷ lệ</th>
                            <th class="px-3.5 py-2.5 text-right">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach ($planRows as $row)
                            @php
                                $p = $row['plan'];
                                $st = $row['stats'];
                            @endphp
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="px-3.5 py-2.5 font-medium text-[#0F172A]">
                                    {{ \App\Support\DateTimeHelper::formatDate($p->planned_date) }}
                                </td>
                                <td class="px-3.5 py-2.5">
                                    <x-badge :variant="$p->status->badgeVariant()">{{ $p->status->label() }}</x-badge>
                                </td>
                                <td class="max-w-xs truncate px-3.5 py-2.5 text-[#64748B]">
                                    {{ $p->main_goal ?: '—' }}
                                </td>
                                <td class="px-3.5 py-2.5">
                                    {{ $st['completed_count'] }}/{{ $st['valid_total'] }}
                                    @if ($st['cancelled_count'] > 0)
                                        <span class="text-[11.5px] text-[#64748B]">({{ $st['cancelled_count'] }} hủy)</span>
                                    @endif
                                </td>
                                <td class="px-3.5 py-2.5 text-[#64748B]">
                                    {{ $st['unplanned_count'] }} / {{ $st['rolled_over_count'] }}
                                </td>
                                <td class="px-3.5 py-2.5 font-medium text-[#0F172A]">
                                    {{ $st['completion_rate'] !== null ? $st['completion_rate'].'%' : 'Chưa có dữ liệu' }}
                                </td>
                                <td class="px-3.5 py-2.5 text-right">
                                    <a href="{{ route('daily-plan.index', ['date' => $p->planned_date->toDateString()]) }}"
                                       class="font-medium text-[#2563EB] hover:underline">
                                        Xem chi tiết
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($plans->hasPages())
                <div>{{ $plans->links() }}</div>
            @endif
        @endif
    </div>
</x-app-layout>
