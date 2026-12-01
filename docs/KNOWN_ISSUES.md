# Các Vấn Đề & Giới Hạn Đã Biết — Work App

## 1. Hạ tầng & Môi trường hiện tại (Phase 0)
- **Migration `0001_01_01_000002_create_jobs_table`**: Hiện đang ở trạng thái `Pending` khi kiểm tra `php artisan migrate:status` (sẽ chạy ở Phase 1 khi cấu hình DB & Queue).
- **Testing DB (`phpunit.xml`)**: Đang cấu hình mặc định `sqlite` `:memory:` để chạy test nhanh. Lưu ý các test liên quan đến row-level locking (`SELECT ... FOR UPDATE`), `JSON` hoặc hàm đặc thù MySQL cần có suite kiểm thử xác minh trên MySQL thực tế ở Phase 5 và Phase 10.
- **Public vs Private Storage**: `storage/app/public` cho phép truy cập trực tiếp qua URL `public/storage`. Tài liệu đính kèm riêng tư (không phải ảnh công khai) và file backup phải lưu ở `storage/app/private` và phục vụ qua route có `auth`.
