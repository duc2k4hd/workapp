@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 8px;font-size:18px;color:#0F172A;">Tổng kết công việc chưa hoàn thành ({{ $payload['date_formatted'] ?? '' }})</h1>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 16px;background-color:#F8FAFC;border:1px solid #E2E8F0;border-radius:6px;">
        <tr>
            <td style="padding:12px 16px;font-size:13px;">
                Tổng công việc: <strong>{{ $payload['total_count'] ?? 0 }}</strong> ·
                Đã xong: <strong style="color:#16A34A;">{{ $payload['completed_count'] ?? 0 }}</strong> ·
                Chưa xong: <strong style="color:#DC2626;">{{ $payload['incomplete_count'] ?? 0 }}</strong> ·
                Tỷ lệ: <strong>{{ $payload['completion_rate'] !== null ? $payload['completion_rate'].'%' : 'Chưa có dữ liệu' }}</strong>
            </td>
        </tr>
    </table>

    @if (! empty($payload['tasks']))
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 18px;border:1px solid #E2E8F0;border-collapse:collapse;">
            <thead>
                <tr style="background-color:#F8FAFC;">
                    <th align="left" style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:12px;color:#64748B;">Công việc chưa hoàn thành</th>
                    <th align="right" style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:12px;color:#64748B;">Chi tiết</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payload['tasks'] as $task)
                    <tr>
                        <td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;color:#0F172A;">
                            <strong>{{ $task['title'] }}</strong>
                            <div style="font-size:11.5px;color:#64748B;">
                                {{ $task['status_label'] }} · Ưu tiên {{ $task['priority'] }}
                                @if (! empty($task['remaining_checklists']))
                                    · Còn {{ $task['remaining_checklists'] }} mục checklist
                                @endif
                            </div>
                        </td>
                        <td align="right" style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:11.5px;color:#64748B;">
                            @if (! empty($task['deadline_formatted']))
                                <div>Hạn: {{ $task['deadline_formatted'] }}</div>
                            @endif
                            @if (($task['rollover_count'] ?? 0) > 0)
                                <div style="color:#D97706;">Hoãn {{ $task['rollover_count'] }} lần</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p style="margin:0 0 18px;font-size:13px;color:#64748B;">
        Các công việc bật tự động chuyển ngày và chưa hoàn thành trước 00:00 sẽ được chuyển sang ngày tiếp theo khi sang ngày mới.
    </p>

    <a href="{{ $payload['action_url'] ?? \App\Support\AppUrl::to('/daily-plan') }}"
       style="display:inline-block;padding:10px 18px;background-color:#2563EB;color:#FFFFFF;text-decoration:none;border-radius:6px;font-weight:600;font-size:13.5px;">
        Mở công việc hôm nay
    </a>
@endsection
