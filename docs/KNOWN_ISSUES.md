# Các Vấn Đề & Giới Hạn Đã Biết — Work App

## 1. Hạ tầng & Môi trường hiện tại
- **Migration `0001_01_01_000002_create_jobs_table`**: Các bảng `jobs`, `job_batches`, `failed_jobs` đã tồn tại sẵn trong MySQL local khi khởi tạo, đã được đồng bộ trạng thái `[1] Ran` trong bảng `migrations`.
- **Font tiếng Việt self-hosted**: Hiện tại CSS đang dùng font stack ưu tiên hệ thống (`Be Vietnam Pro`, `Inter`, `Segoe UI`, `system-ui`). Khi triển khai production hoặc có file `.woff2` của `Be Vietnam Pro`, cần đặt vào `public/assets/fonts/` và khai báo `@font-face` để đồng nhất hiển thị trên mọi thiết bị không cài sẵn font.
- **Testing DB (`phpunit.xml`)**: Đang cấu hình mặc định `sqlite` `:memory:` để chạy test nhanh. Lưu ý các test liên quan đến row-level locking (`SELECT ... FOR UPDATE`), `JSON` hoặc hàm đặc thù MySQL cần có suite kiểm thử xác minh trên MySQL thực tế ở Phase 5 và Phase 10.
- **Public vs Private Storage**: `storage/app/public` cho phép truy cập trực tiếp qua URL `public/storage`. Tài liệu đính kèm riêng tư (không phải ảnh công khai) và file backup phải lưu ở `storage/app/private` và phục vụ qua route có `auth`.
