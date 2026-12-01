@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 8px;font-size:18px;color:#0F172A;">{{ $payload['title'] ?? 'Báo cáo hiệu suất' }}</h1>
    <p style="margin:0 0 16px;color:#64748B;">{{ $payload['period_label'] ?? '' }}</p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 18px;border:1px solid #E2E8F0;border-collapse:collapse;">
        <tr>
            <td style="padding:10px 14px;border-bottom:1px solid #E2E8F0;color:#64748B;">Công việc duy nhất</td>
            <td align="right" style="padding:10px 14px;border-bottom:1px solid #E2E8F0;font-weight:600;">{{ $payload['unique_total'] ?? 0 }}</td>
        </tr>
        <tr>
            <td style="padding:10px 14px;border-bottom:1px solid #E2E8F0;color:#64748B;">Hoàn thành / Chưa xong / Hủy</td>
            <td align="right" style="padding:10px 14px;border-bottom:1px solid #E2E8F0;font-weight:600;">
                {{ $payload['completed_count'] ?? 0 }} / {{ $payload['incomplete_count'] ?? 0 }} / {{ $payload['cancelled_count'] ?? 0 }}
            </td>
        </tr>
        <tr>
            <td style="padding:10px 14px;color:#64748B;">Tỷ lệ hoàn thành</td>
            <td align="right" style="padding:10px 14px;font-weight:600;color:#2563EB;">
                {{ $payload['completion_rate'] !== null ? $payload['completion_rate'].'%' : 'Chưa có dữ liệu' }}
            </td>
        </tr>
    </table>

    <a href="{{ $payload['action_url'] ?? \App\Support\AppUrl::to('/') }}"
       style="display:inline-block;padding:10px 18px;background-color:#2563EB;color:#FFFFFF;text-decoration:none;border-radius:6px;font-weight:600;font-size:13.5px;">
        Xem chi tiết trên Work App
    </a>
@endsection
