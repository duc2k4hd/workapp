@extends('emails.layout')

@section('content')
    <h1 style="margin:0 0 8px;font-size:18px;color:#0F172A;">{{ $payload['heading'] ?? 'Thông báo công việc' }}</h1>
    <p style="margin:0 0 16px;color:#64748B;">{{ $payload['message'] ?? '' }}</p>

    @if (! empty($payload['items']))
        <ul style="margin:0 0 18px;padding-left:18px;color:#0F172A;">
            @foreach ($payload['items'] as $item)
                <li style="margin-bottom:6px;">{{ $item }}</li>
            @endforeach
        </ul>
    @endif

    <a href="{{ $payload['action_url'] ?? \App\Support\AppUrl::to('/') }}"
       style="display:inline-block;padding:10px 18px;background-color:#2563EB;color:#FFFFFF;text-decoration:none;border-radius:6px;font-weight:600;font-size:13.5px;">
        {{ $payload['action_label'] ?? 'Mở Work App' }}
    </a>
@endsection
