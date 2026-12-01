Work App - Tổng kết công việc chưa hoàn thành ({{ $payload['date_formatted'] ?? '' }})

Tổng công việc: {{ $payload['total_count'] ?? 0 }}
Đã hoàn thành: {{ $payload['completed_count'] ?? 0 }}
Chưa hoàn thành: {{ $payload['incomplete_count'] ?? 0 }}
Tỷ lệ hoàn thành: {{ $payload['completion_rate'] !== null ? $payload['completion_rate'].'%' : 'Chưa có dữ liệu' }}

@if (! empty($payload['tasks']))
Danh sách công việc chưa hoàn thành:
@foreach ($payload['tasks'] as $task)
- {{ $task['title'] }} [{{ $task['status_label'] }} | {{ $task['priority'] }}]@if (($task['rollover_count'] ?? 0) > 0) (Hoãn {{ $task['rollover_count'] }} lần)@endif

@endforeach
@endif

Các công việc bật tự động chuyển ngày và chưa hoàn thành trước 00:00 sẽ được chuyển sang ngày tiếp theo.
Mở công việc hôm nay: {{ $payload['action_url'] ?? \App\Support\AppUrl::to('/daily-plan') }}
