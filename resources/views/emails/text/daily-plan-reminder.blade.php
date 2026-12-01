Work App - Nhắc xác nhận kế hoạch ngày {{ $payload['date_formatted'] ?? '' }}

Trạng thái: {{ $payload['plan_status_label'] ?? 'Chưa xác nhận' }}
Số công việc tồn đọng: {{ $payload['backlog_count'] ?? 0 }}

@if (! empty($payload['attention_tasks']))
Công việc cần chú ý:
@foreach ($payload['attention_tasks'] as $task)
- {{ $task['title'] }} ({{ $task['priority'] }})
@endforeach
@endif

Mở kế hoạch hôm nay: {{ $payload['action_url'] ?? \App\Support\AppUrl::to('/daily-plan') }}
