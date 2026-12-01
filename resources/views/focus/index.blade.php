@php
    $formatDuration = static function (int $seconds): string {
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    };
@endphp

<x-app-layout pageTitle="Focus & Tính Giờ" heading="Focus & Theo Dõi Thời Gian">
    <div class="mx-auto max-w-4xl space-y-5">
        {{-- Active Timer / Start Form --}}
        <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-5">
            @if ($activeEntry !== null)
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <x-badge :variant="$activeEntry->isPaused() ? 'warning' : 'success'">
                                {{ $activeEntry->isPaused() ? 'Đang tạm dừng' : 'Đang tính giờ' }}
                            </x-badge>
                            <span class="text-[12px] text-[#64748B]">
                                Chế độ: {{ $activeEntry->mode === 'pomodoro' ? 'Pomodoro ('.$activeEntry->pomodoro_minutes.' phút)' : 'Tính giờ liên tục' }}
                            </span>
                        </div>
                        <p class="text-[15px] font-semibold text-[#0F172A]">
                            {{ $activeEntry->task?->title ?? 'Phiên làm việc tự do' }}
                        </p>
                        <p id="focus-live-clock"
                           data-live-timer
                           data-elapsed="{{ $activeEntry->liveElapsedSeconds() }}"
                           data-running="{{ $activeEntry->isRunning() ? '1' : '0' }}"
                           class="font-mono text-[28px] font-bold tracking-tight text-[#2563EB]">
                            {{ $formatDuration($activeEntry->liveElapsedSeconds()) }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($activeEntry->isRunning())
                            <form method="POST" action="{{ route('time-entries.pause', $activeEntry) }}">
                                @csrf
                                <x-button type="submit" variant="secondary">Tạm dừng</x-button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('time-entries.resume', $activeEntry) }}">
                                @csrf
                                <x-button type="submit">Tiếp tục</x-button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('time-entries.stop', $activeEntry) }}">
                            @csrf
                            <x-button type="submit" variant="danger">Kết thúc & Lưu</x-button>
                        </form>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('time-entries.start') }}" class="space-y-4">
                    @csrf
                    <div class="flex items-center justify-between">
                        <h2 class="text-[15px] font-semibold text-[#0F172A]">Bắt đầu phiên làm việc</h2>
                        <span class="text-[12.5px] text-[#64748B]">Hôm nay đã ghi nhận: <strong class="text-[#0F172A]">{{ $formatDuration($todaySeconds) }}</strong></span>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-3">
                        <x-select label="Công việc (tùy chọn)" name="task_id">
                            <option value="">Phiên làm việc chung</option>
                            @foreach ($tasks as $t)
                                <option value="{{ $t->id }}">{{ $t->title }}</option>
                            @endforeach
                        </x-select>

                        <x-select label="Chế độ" name="mode">
                            <option value="timer">Timer liên tục</option>
                            <option value="pomodoro">Pomodoro</option>
                        </x-select>

                        <x-input label="Pomodoro (phút)" name="pomodoro_minutes" type="number" min="1" max="180" value="25" />
                    </div>

                    <div class="flex justify-end">
                        <x-button type="submit">Bắt đầu tính giờ</x-button>
                    </div>
                </form>
            @endif
        </section>

        {{-- Manual Time Entry --}}
        <section class="rounded-[6px] border border-[#E2E8F0] bg-[#F8FAFC] p-4">
            <h2 class="mb-3 text-[14px] font-semibold text-[#0F172A]">Nhập thời gian thủ công</h2>
            <form method="POST" action="{{ route('time-entries.manual') }}" class="grid gap-3 sm:grid-cols-4 sm:items-end">
                @csrf
                <x-select label="Công việc" name="task_id">
                    <option value="">Chung</option>
                    @foreach ($tasks as $t)
                        <option value="{{ $t->id }}">{{ $t->title }}</option>
                    @endforeach
                </x-select>
                <x-input label="Bắt đầu" name="started_at" type="datetime-local" required />
                <x-input label="Kết thúc" name="ended_at" type="datetime-local" required />
                <x-button type="submit" variant="secondary">Ghi nhận</x-button>
            </form>
        </section>

        {{-- 7-Day Daily Totals (midnight split safe) --}}
        <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
            <h2 class="mb-3 text-[14px] font-semibold text-[#0F172A]">Thời gian làm việc 7 ngày gần nhất</h2>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-7">
                @foreach ($dailyTotals as $dStr => $sec)
                    <div class="rounded-[5px] border border-[#E2E8F0] bg-[#F8FAFC] p-2 text-center">
                        <p class="text-[11.5px] text-[#64748B]">{{ \Carbon\CarbonImmutable::parse($dStr)->format('d/m') }}</p>
                        <p class="mt-0.5 font-mono text-[13px] font-semibold text-[#0F172A]">{{ intdiv($sec, 60) }}p</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- History Table --}}
        <section class="space-y-2">
            <h2 class="text-[14.5px] font-semibold text-[#0F172A]">Lịch sử phiên làm việc</h2>
            @if ($entries->isEmpty())
                <x-empty-state icon="clock" title="Chưa có phiên làm việc nào" description="Bắt đầu tính giờ ở trên để theo dõi thời gian thực tế." />
            @else
                <div class="overflow-x-auto rounded-[6px] border border-[#E2E8F0] bg-white">
                    <table class="w-full text-left text-[13px]">
                        <thead class="border-b border-[#E2E8F0] bg-[#F8FAFC] text-[12px] font-semibold text-[#64748B]">
                            <tr>
                                <th class="px-3.5 py-2.5">Công việc</th>
                                <th class="px-3.5 py-2.5">Khoảng thời gian</th>
                                <th class="px-3.5 py-2.5">Thời lượng</th>
                                <th class="px-3.5 py-2.5 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            @foreach ($entries as $entry)
                                <tr>
                                    <td class="px-3.5 py-2.5 font-medium text-[#0F172A]">
                                        {{ $entry->task?->title ?? 'Phiên tự do' }}
                                        @if ($entry->is_manual_edited)
                                            <x-badge variant="neutral">Thủ công</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-2.5 text-[#64748B]">
                                        {{ \App\Support\DateTimeHelper::formatDateTime($entry->started_at) }} → {{ \App\Support\DateTimeHelper::formatDateTime($entry->ended_at) }}
                                    </td>
                                    <td class="px-3.5 py-2.5 font-mono font-semibold text-[#0F172A]">
                                        {{ $formatDuration($entry->duration_seconds) }}
                                    </td>
                                    <td class="px-3.5 py-2.5 text-right">
                                        <form method="POST" action="{{ route('time-entries.destroy', $entry) }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-button type="submit" variant="ghost" size="sm" class="text-[#DC2626]">Xóa</x-button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($entries->hasPages())
                    <div>{{ $entries->links() }}</div>
                @endif
            @endif
        </section>
    </div>
</x-app-layout>
