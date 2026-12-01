@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 8px;font-size:18px;color:#0F172A;">Nhắc xác nhận kế hoạch ngày {{ $payload['date_formatted'] ?? '' }}</h1>
    <p style="margin:0 0 16px;color:#64748B;">
        Trạng thái hiện tại: <strong style="color:#D97706;">{{ $payload['plan_status_label'] ?? 'Chưa xác nhận' }}</strong>.
        Hiện có <strong>{{ $payload['backlog_count'] ?? 0 }}</strong> công việc tồn đọng cần chú ý.
    </p>

    @if (! empty($payload['attention_tasks']))
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 20px;border:1px solid #E2E8F0;border-radius:6px;border-collapse:collapse;">
            <thead>
                <tr style="background-color:#F8FAFC;">
                    <th align="left" style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:12px;color:#64748B;">Công việc cần chú ý</th>
                    <th align="right" style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:12px;color:#64748B;">Ưu tiên</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($payload['attention_tasks'] as $task)
                    <tr>
                        <td style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:13px;color:#0F172A;">
                            {{ $task['title'] }}
                            @if (! empty($task['deadline_formatted']))
                                <div style="font-size:11px;color:#64748B;">Hạn: {{ $task['deadline_formatted'] }}</div>
                            @endif
                        </td>
                        <td align="right" style="padding:8px 12px;border-bottom:1px solid #E2E8F0;font-size:12px;font-weight:600;color:#2563EB;">
                            {{ $task['priority'] }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <a href="{{ $payload['action_url'] ?? \App\Support\AppUrl::to('/daily-plan') }}"
       style="display:inline-block;padding:10px 18px;background-color:#2563EB;color:#FFFFFF;text-decoration:none;border-radius:6px;font-weight:600;font-size:13.5px;">
        Mở kế hoạch hôm nay
    </a>
@endsection
