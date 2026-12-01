{{ $payload['heading'] ?? 'Thông báo công việc' }}

{{ $payload['message'] ?? '' }}

@if (! empty($payload['items']))
@foreach ($payload['items'] as $item)
- {{ $item }}
@endforeach
@endif

Mở Work App: {{ $payload['action_url'] ?? \App\Support\AppUrl::to('/') }}
