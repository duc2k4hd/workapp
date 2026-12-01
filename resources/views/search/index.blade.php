<x-app-layout pageTitle="Tìm Kiếm" heading="Tìm Kiếm Toàn Hệ Thống">
    <div class="mx-auto max-w-4xl space-y-5">
        <form method="GET" action="{{ route('search.index') }}" class="flex gap-2">
            <input type="search"
                   name="q"
                   value="{{ $query }}"
                   autofocus
                   placeholder="Tìm công việc, mô tả, checklist, tag, dự án, mục tiêu, ghi chú..."
                   class="h-10 flex-1 rounded-[6px] border border-[#E2E8F0] bg-white px-3.5 text-[14px] focus:border-[#2563EB] focus:outline-none">
            <x-button type="submit" size="md">Tìm kiếm</x-button>
        </form>

        @if ($query === '')
            <x-empty-state icon="search" title="Nhập từ khóa để tìm kiếm" description="Bạn cũng có thể nhấn Ctrl+K (hoặc Cmd+K trên macOS) ở bất kỳ đâu để mở Command Palette." />
        @else
            <div class="space-y-4">
                <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                    <h2 class="mb-2.5 text-[14px] font-semibold text-[#0F172A]">Công việc ({{ count($results['tasks']) }})</h2>
                    @forelse ($results['tasks'] as $item)
                        <a href="{{ $item['url'] }}" class="flex items-center justify-between border-b border-[#E2E8F0] py-2 text-[13px] last:border-b-0 hover:bg-[#F8FAFC]">
                            <span class="font-medium text-[#0F172A]">{{ $item['title'] }}</span>
                            <span class="text-[12px] text-[#64748B]">{{ $item['status_label'] }} · {{ $item['priority'] }}</span>
                        </a>
                    @empty
                        <p class="text-[13px] text-[#64748B]">Không tìm thấy công việc phù hợp.</p>
                    @endforelse
                </section>

                <div class="grid gap-4 md:grid-cols-3">
                    <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                        <h2 class="mb-2 text-[13.5px] font-semibold text-[#0F172A]">Dự án ({{ count($results['projects']) }})</h2>
                        @forelse ($results['projects'] as $p)
                            <a href="{{ $p['url'] }}" class="block py-1 text-[13px] text-[#2563EB] hover:underline">{{ $p['name'] }}</a>
                        @empty
                            <p class="text-[12.5px] text-[#64748B]">Không có kết quả.</p>
                        @endforelse
                    </section>

                    <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                        <h2 class="mb-2 text-[13.5px] font-semibold text-[#0F172A]">Mục tiêu ({{ count($results['goals']) }})</h2>
                        @forelse ($results['goals'] as $g)
                            <a href="{{ $g['url'] }}" class="block py-1 text-[13px] text-[#2563EB] hover:underline">{{ $g['title'] }}</a>
                        @empty
                            <p class="text-[12.5px] text-[#64748B]">Không có kết quả.</p>
                        @endforelse
                    </section>

                    <section class="rounded-[6px] border border-[#E2E8F0] bg-white p-4">
                        <h2 class="mb-2 text-[13.5px] font-semibold text-[#0F172A]">Ghi chú ({{ count($results['notes']) }})</h2>
                        @forelse ($results['notes'] as $n)
                            <a href="{{ $n['url'] }}" class="block py-1 text-[13px] text-[#2563EB] hover:underline">{{ $n['title'] }}</a>
                        @empty
                            <p class="text-[12.5px] text-[#64748B]">Không có kết quả.</p>
                        @endforelse
                    </section>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
