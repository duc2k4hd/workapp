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

## ADR-006: Tối ưu SARGable Queries, Composite Indexes & Cache nhẹ cho quy mô hàng triệu dữ liệu/user
- **Bối cảnh**: Hệ thống cần tốc độ phản hồi nhanh tự nhiên (không ỷ lại cache để che giấu code chậm) và chịu tải quy mô hàng triệu bản ghi / hàng triệu người dùng.
- **Quyết định**:
  - Loại bỏ 100% `whereDate(...)` (vốn bọc hàm `DATE()` làm vô hiệu B-tree index trên MySQL), chuyển sang helper SARGable `DateTimeHelper::whereDateEquals` / `whereDateBetween` / `whereDateLessThan` / `whereDateBound`.
  - Bổ sung composite indexes bắt đầu bằng `user_id` hoặc khóa lọc cron (`tasks_user_completed_del_idx`, `tasks_user_prio_status_idx`, `tasks_user_rollover_idx`, `tasks_user_updated_idx`, `tasks_rollover_cron_idx`, `notifications_unread_covering_idx`, `user_settings_plan_reminder_idx`, `user_settings_incomplete_report_idx`, `projects_user_nav_idx`, `weekly_plan_tasks_assigned_idx`).
  - Lọc thẳng `user_settings` và `tasks` bằng index trước khi chunk trong các Scheduler commands (`SendDailyPlanRemindersCommand`, `SendDailyIncompleteReportsCommand`, `RolloverService`, `BackupCommand`), cập nhật bulk O(1) RAM cho `markAllRead`, select tối thiểu cột cần thiết (tránh tải cột `text` nặng khi thống kê), và chỉ lưu `stdClass` thuần trong short-TTL `Cache::remember` kèm invalidation tường minh.
