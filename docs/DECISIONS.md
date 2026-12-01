# Nhật Ký Quyết Định Kiến Trúc (ADR) — Work App

## ADR-001: Kiến trúc Modular Monolith trên Laravel 13
- **Bối cảnh**: Ứng dụng cá nhân 1 người dùng (Admin), cần tốc độ phát triển, triển khai đơn giản, bảo trì dài hạn và liên kết chặt chẽ giữa các module.
- **Quyết định**: Sử dụng Laravel 13 Modular Monolith (Controller mỏng + Service/Action + FormRequest + Enum + Eloquent). Không tách microservice, không tạo Repository/Interface dư thừa.

## ADR-002: Stack Frontend Blade + Alpine.js + Tailwind CSS v4 + Vite
- **Bối cảnh**: Cần tải nhanh, hỗ trợ SSR title/meta, optimistic UI cho check/kéo thả/drawer, không phình bundle.
- **Quyết định**: Blade SSR kết hợp Alpine.js + Fetch API JSON và Tailwind CSS v4 qua Vite 8. Build output đặt trong `public/assets/` thay vì `public/build/`.

## ADR-003: Lưu trữ UTC trong DB, `DATE` thuần cho ngày lịch, hiển thị `Asia/Ho_Chi_Minh`
- **Bối cảnh**: Tránh lỗi lệch ngày khi rollover `00:00` hoặc chuyển đổi múi giờ.
- **Quyết định**: Timestamp (`created_at`, `deadline`, `started_at`, ...) lưu UTC; các cột ngày lịch (`scheduled_date`, `planned_date`, `week_start_date`) dùng kiểu `DATE` thuần theo múi giờ nghiệp vụ `Asia/Ho_Chi_Minh`.

## ADR-004: Tách `daily_plan_tasks` làm Snapshot lịch sử ngày khi Rollover
- **Bối cảnh**: Nếu chỉ cập nhật `tasks.scheduled_date`, lịch sử tỷ lệ hoàn thành của ngày cũ sẽ bị mất hoặc sai lệch khi task được hoàn thành ở ngày mới.
- **Quyết định**: Dùng `daily_plan_tasks` lưu `end_of_day_status`, `rolled_over_to_date`, `completed_at_in_plan` kết hợp `task_rollovers` (`UNIQUE(task_id, from_date, to_date)`).

## ADR-005: Database Queue & Database Cache cho giai đoạn triển khai chuẩn
- **Bối cảnh**: Đơn giản hóa vận hành trên VPS/server cá nhân mà vẫn đảm bảo `queue`, `retry`, `failed_jobs`.
- **Quyết định**: Dùng `QUEUE_CONNECTION=database` và `CACHE_STORE=database`. Thiết kế sẵn ràng buộc DB (`lockForUpdate`, `UNIQUE` constraints) để không phụ thuộc hoàn toàn vào Redis lock.
