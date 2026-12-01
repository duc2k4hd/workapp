Work App - {{ $payload['title'] ?? 'Báo cáo hiệu suất' }}
{{ $payload['period_label'] ?? '' }}

Công việc duy nhất: {{ $payload['unique_total'] ?? 0 }}
Hoàn thành / Chưa xong / Hủy: {{ $payload['completed_count'] ?? 0 }} / {{ $payload['incomplete_count'] ?? 0 }} / {{ $payload['cancelled_count'] ?? 0 }}
Tỷ lệ hoàn thành: {{ $payload['completion_rate'] !== null ? $payload['completion_rate'].'%' : 'Chưa có dữ liệu' }}

Xem chi tiết: {{ $payload['action_url'] ?? \App\Support\AppUrl::to('/') }}
