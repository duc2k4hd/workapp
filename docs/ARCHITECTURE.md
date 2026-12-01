# Kiến Trúc Hệ Thống — Work App

## 1. Tổng quan kiến trúc
Work App áp dụng mô hình **Modular Monolith** trên nền **Laravel 13 + PHP 8.4**, tối ưu cho ứng dụng cá nhân: đơn giản khi triển khai, rõ ràng về ranh giới nghiệp vụ, dễ kiểm thử và bảo trì dài hạn.

```
[Browser / PWA (Desktop & Mobile)]
        │  HTTPS (Blade + Alpine.js + Tailwind v4 + Vite)
        ▼
[Laravel Web Layer]
  ├── Routes (web.php, auth.php) + Middleware (auth, throttle, security headers)
  ├── FormRequests (Validation)
  ├── Controllers (Mỏng: nhận request -> gọi Service/Action -> trả View/JSON)
  └── Blade Components & Partials (Không chứa DB query / business logic)
        │
        ▼
[Application / Domain Layer]
  ├── app/Enums/ (TaskStatus, TaskPriority, PlanStatus, ProjectStatus, ...)
  ├── app/Services/ (TaskService, DailyPlanService, RolloverService, RecurrenceService, NotificationDispatcher, ReportService, ...)
  ├── app/Actions/ (Các thao tác đơn lẻ dùng lại được)
  ├── app/Events/ & app/Listeners/ (Ghi TaskActivity, cập nhật cache nhẹ)
  └── app/Policies/ (Kiểm tra ownership user_id)
        │
        ▼
[Infrastructure & Async Layer]
  ├── Eloquent Models (app/Models/) -> MySQL / MariaDB
  ├── Jobs & Queue Worker (database queue) -> Mail / Notifications
  ├── Console Commands & Scheduler -> Rollover, Recurrence, Reconciliation, Reminders
  └── Storage (public disk -> storage/app/public | local disk -> storage/app/private)
```

## 2. Cấu trúc thư mục quy ước
- `app/Enums/`: Toàn bộ Enum hệ thống (TitleCase keys).
- `app/Services/`: Business logic chính, sử dụng `DB::transaction()` cho thao tác đa bảng.
- `app/Http/Requests/`: Toàn bộ validation rules & thông báo lỗi tiếng Việt.
- `app/Http/Controllers/`: Chia theo module (`Auth/`, `TaskController`, `DailyPlanController`, `Api/` hoặc JSON endpoints cho optimistic UI).
- `app/Console/Commands/`: Các command `workapp:*` cho scheduler & CLI.
- `config/workapp.php`: Cấu hình tập trung (domain, timezone `Asia/Ho_Chi_Minh`, format ngày/giờ, giờ nhắc mặc định, giới hạn upload, retention thùng rác).
- `resources/views/components/`: Reusable UI components (`button`, `drawer`, `bottom-sheet`, `task-row`, `badge`, `toast`, `confirm-dialog`, ...).
- `public/assets/`: Toàn bộ asset build cho production (`css/`, `js/`, `fonts/`, `vendor/`, `build/`). Vite sẽ cấu hình `buildDirectory: 'assets/build'` (hoặc output vào `public/assets/`) để không dùng `public/build` mặc định.
- `storage/app/public/`: Ảnh công khai (`branding/`, `avatars/`, `tasks/`, `projects/`, `attachments/`, `thumbnails/`, `pwa/`, `uploads/`).
- `storage/app/private/`: Tài liệu đính kèm riêng tư & file backup (không truy cập trực tiếp qua URL).

## 3. Luồng tương tác Frontend & Optimistic UI
- Sử dụng **Blade SSR** cho lần tải trang đầu tiên (nhanh, chuẩn SEO/Title, không phụ thuộc SPA bundle nặng).
- Sử dụng **Alpine.js + Fetch API (JSON)** cho các thao tác nhanh: check hoàn thành task, đổi ưu tiên, mở detail drawer bên phải, kéo thả, Quick Create, Undo toast, Global Search (`Ctrl+K`).
- Mọi thao tác optimistic UI phải có cơ chế **rollback state + hiển thị toast lỗi** nếu server trả về lỗi HTTP >= 400.

## 4. Xử lý thời gian & Múi giờ
- `config/app.php` giữ `'timezone' => 'UTC'` để lưu trữ nhất quán trong MySQL.
- `config/workapp.php` giữ `'timezone' => 'Asia/Ho_Chi_Minh'`.
- Helper/Service ngày giờ (`DateHelper` hoặc Carbon macro) chuyển đổi UTC <-> `Asia/Ho_Chi_Minh` khi hiển thị và xác định ranh giới ngày (`00:00:00` – `23:59:59` giờ VN).
- Các cột ngày lịch (`scheduled_date`, `planned_date`, `week_start_date`, `month_date`) dùng kiểu `DATE` thuần, không dịch timezone.
