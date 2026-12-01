# Work App — Context Chính Thức Toàn Dự Án

## 1. Tổng quan dự án
- **Tên dự án**: Work App
- **Tên website**: Quản Lý Công Việc Hàng Ngày Chi Tiết & Tiện Lợi | Work App
- **Domain production**: `https://workapp.id.vn`
- **Đối tượng sử dụng**: Cá nhân (1 tài khoản Admin, không đa vai trò, không multi-tenant, không đăng ký công khai).
- **Ngôn ngữ mặc định**: Tiếng Việt (`vi`).
- **Múi giờ nghiệp vụ**: `Asia/Ho_Chi_Minh`.
- **Định dạng**: Ngày `dd/MM/yyyy`, Giờ `HH:mm`, Ngày giờ `dd/MM/yyyy HH:mm`, Ngày đầu tuần: Thứ Hai.
- **Cấu hình tập trung**: Thông tin domain, timezone, tên ứng dụng, quy tắc rollover/notification mặc định phải quản lý tập trung qua `config/workapp.php` và `.env`, không hardcode rải rác.

## 2. Mục tiêu sản phẩm
Xây dựng hệ sinh thái quản lý công việc cá nhân thống nhất (không rời rạc): lập kế hoạch ngày/tuần/tháng, quản lý mục tiêu & dự án, checklist & subtask, công việc định kỳ, tự động chuyển tiếp công việc (rollover) bảo toàn lịch sử, nhắc nhở email (08:00 chưa lập kế hoạch, 22:00 việc chưa xong), theo dõi thời gian làm việc & Focus/Pomodoro, báo cáo hiệu suất chính xác không đếm trùng, tìm kiếm toàn hệ thống, ghi chú & đính kèm tài liệu, PWA cài đặt trên desktop & mobile.

## 3. Tech Stack
- **Backend**: Laravel `^13.17` (đang cài `13.44.1`), PHP `8.4.4`, Eloquent ORM, Form Request Validation, Service/Action classes, Events, Jobs, Mail, Notifications, Scheduler, Queue (`database`), Cache (`database`), Session (`database`).
- **Database**: MySQL / MariaDB (Production & Local). Test nhanh dùng SQLite `:memory:`, test concurrency/locking bắt buộc xác minh trên MySQL.
- **Frontend**: Laravel Blade, Alpine.js, Tailwind CSS v4 (`@tailwindcss/vite` ^4.0.0), Vite `^8.0.0`, Lucide Icons, Font Be Vietnam Pro / Inter (self-hosted).
- **Testing & Formatter**: PHPUnit `^12.5.12`, Laravel Pint `^1.27`.

## 4. Kiến trúc
- **Modular Monolith** trên Laravel. Không dùng microservice, không tạo Repository/Interface dư thừa.
- Controller mỏng, Service/Action xử lý nghiệp vụ & transaction, FormRequest validate backend, Enum cho trạng thái/ưu tiên.
- Không đưa business logic phức tạp hoặc DB query vào Blade.
- Chi tiết xem tại [ARCHITECTURE.md](ARCHITECTURE.md).

## 5. Quy tắc code
- Tuân thủ `AGENTS.md` (Laravel Boost + PHP 8.4 rules: explicit return types, type hints, curly braces cho mọi control structure, constructor property promotion, PHPDoc array shapes).
- Không magic number / magic string rải rác — dùng Enum hoặc `config/workapp.php`.
- Sử dụng `vendor/bin/pint --dirty --format agent` sau khi sửa PHP.

## 6. Quy tắc UI/UX
- Phong cách tinh gọn kiểu Linear / Todoist / TickTick / Things 3. Tránh gradient thừa, glassmorphism, card khổng lồ, emoji thay icon, hero section trong app quản trị.
- Bảng màu chính thức, typography (13–14px desktop, 14–16px mobile, input iOS >= 16px), spacing, Application Shell (desktop sidebar 210–230px + right detail drawer; mobile bottom nav 5 mục + bottom sheet + full-screen dialog) xem tại [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md).
- Page title chuẩn: `Quản Lý Công Việc Hàng Ngày Chi Tiết & Tiện Lợi | Work App` (trang chính) và `Tên Trang | Work App` (Title Case). Trang cá nhân đặt `noindex, nofollow`.

## 7. Quy tắc nghiệp vụ quan trọng
- Xem chi tiết tại [BUSINESS_RULES.md](BUSINESS_RULES.md).
- Phân biệt rạch ròi `scheduled_date` (ngày thực hiện) và `deadline` (hạn chót).
- Task trong kế hoạch ngày/tuần/tháng dùng chung 1 `task_id`, không nhân bản task.
- Rollover lúc `00:00` giữ nguyên `task_id`, checklist, attachments, thời gian đã làm; cập nhật `scheduled_date`, tăng `rollover_count`, ghi snapshot vào `daily_plan_tasks` và `task_rollovers` để không làm sai lịch sử ngày cũ.
- Ngày có task rollover sang nhưng chưa xác nhận vẫn là chưa xác nhận kế hoạch (`draft` hoặc chưa có bản ghi).
- Thống kê không đếm trùng `task_id` khi tổng hợp tuần/tháng.

## 8. Quy tắc quản lý database
- Xem chi tiết tại [DATABASE_DESIGN.md](DATABASE_DESIGN.md).
- Timestamp lưu UTC, chuyển `Asia/Ho_Chi_Minh` khi hiển thị/tính ngày.
- Ngày lịch (`planned_date`, `scheduled_date`) dùng kiểu `DATE`, không convert timezone.
- Soft delete cho dữ liệu cần khôi phục (mặc định giữ 30 ngày). Không `migrate:fresh` / `db:wipe` trên dữ liệu thật.

## 9. Quy tắc bảo mật
- Xem chi tiết tại [SECURITY.md](SECURITY.md).
- Mọi route dữ liệu cá nhân phải qua `auth` middleware + ownership check (`user_id`).
- Rate limit đăng nhập, CSRF, HttpOnly/Secure/SameSite cookie, CSP, upload MIME validation, không lưu secrets trong repo/log.

## 10. Quy tắc quản lý file & assets
- Ảnh upload lưu tại `storage/app/public/{branding,avatars,tasks,projects,attachments,thumbnails,pwa,uploads}` qua public disk & `public/storage` symlink. Không lưu Base64 vào DB.
- Tài liệu đính kèm riêng tư (không phải ảnh công khai) lưu ở protected disk (`local` / `private`) và tải qua route có authentication.
- CSS/JS/Fonts build output cho production nằm trong `public/assets/` (`css/`, `js/`, `fonts/`, `vendor/`, `build/`). Cấu hình Vite build directory về `public/assets/build` (hoặc tương đương trong `public/assets`), không phụ thuộc CDN.

## 11. Quy tắc kiểm thử
- Xem chi tiết tại [TESTING_PLAN.md](TESTING_PLAN.md).
- Phân chia `tests/Unit`, `tests/Feature`, `tests/Integration`, `tests/Browser`.
- Dùng Carbon time travel cho scheduler/rollover, `Mail::fake` / `Queue::fake` phù hợp, và integration test thật cho transaction/locking trên MySQL.

## 12. Quy tắc Git và Commit
- Sau mỗi nhóm thay đổi code, AI đề xuất **1 commit message tiếng Việt có dấu** theo Conventional Commits (`feat`, `fix`, `refactor`, `perf`, `style`, `test`, `docs`, `chore`, `build`, `ci`, `security`).
- **Tuyệt đối**: Chỉ in commit message trong chat, không in dạng lệnh shell, không chạy `git add` / `git commit` / `git push` / `git reset` / `git rebase`.

## 13. Danh sách Module & Context
1. [AUTH_CONTEXT.md](modules/AUTH_CONTEXT.md) — Xác thực & tài khoản Admin
2. [DASHBOARD_CONTEXT.md](modules/DASHBOARD_CONTEXT.md) — Tổng quan
3. [TASK_CONTEXT.md](modules/TASK_CONTEXT.md) — Công việc cốt lõi & Inbox
4. [CHECKLIST_CONTEXT.md](modules/CHECKLIST_CONTEXT.md) — Checklist & Subtask
5. [DAILY_PLAN_CONTEXT.md](modules/DAILY_PLAN_CONTEXT.md) — Kế hoạch ngày
6. [WEEKLY_PLAN_CONTEXT.md](modules/WEEKLY_PLAN_CONTEXT.md) — Kế hoạch tuần
7. [MONTHLY_PLAN_CONTEXT.md](modules/MONTHLY_PLAN_CONTEXT.md) — Kế hoạch tháng
8. [CALENDAR_CONTEXT.md](modules/CALENDAR_CONTEXT.md) — Lịch công việc
9. [PROJECT_CONTEXT.md](modules/PROJECT_CONTEXT.md) — Dự án
10. [GOAL_CONTEXT.md](modules/GOAL_CONTEXT.md) — Mục tiêu & Cột mốc
11. [RECURRING_TASK_CONTEXT.md](modules/RECURRING_TASK_CONTEXT.md) — Công việc định kỳ
12. [ROLLOVER_CONTEXT.md](modules/ROLLOVER_CONTEXT.md) — Tự động chuyển công việc & phục hồi
13. [NOTIFICATION_CONTEXT.md](modules/NOTIFICATION_CONTEXT.md) — Thông báo & Email
14. [TIME_TRACKING_CONTEXT.md](modules/TIME_TRACKING_CONTEXT.md) — Theo dõi thời gian & Focus/Pomodoro
15. [REPORT_CONTEXT.md](modules/REPORT_CONTEXT.md) — Báo cáo & Thống kê
16. [SEARCH_CONTEXT.md](modules/SEARCH_CONTEXT.md) — Tìm kiếm toàn hệ thống & Bộ lọc lưu
17. [ATTACHMENT_CONTEXT.md](modules/ATTACHMENT_CONTEXT.md) — Ghi chú & Đính kèm tài liệu
18. [SETTINGS_CONTEXT.md](modules/SETTINGS_CONTEXT.md) — Cài đặt hệ thống
19. [PWA_CONTEXT.md](modules/PWA_CONTEXT.md) — PWA & Trải nghiệm Mobile
20. [BACKUP_CONTEXT.md](modules/BACKUP_CONTEXT.md) — Backup, Restore & Thùng rác

## 14. Trạng thái phát triển hiện tại
- **Phase hiện tại**: Đã hoàn thành Phase 9 (PWA & Mobile Experience), chuẩn bị bước sang Phase 10 (Hardening: Backup/Restore, Trash auto-cleanup, Security & Performance Audit).
- **Code hiện có**: Foundation (Phase 1) + Core Task (Phase 2) + Daily Plan & Dashboard (Phase 3) + Weekly/Monthly/Goals (Phase 4) + Automation Recurring/Rollover (Phase 5) + Notification & Email Outbox/Dispatcher (Phase 6) + Productivity Calendar/Focus/Search/Notes/Attachments (Phase 7) + Reporting & Dashboard Widgets (Phase 8) + PWA & Mobile (Phase 9).
- **Tiến độ chi tiết**: Xem [PROGRESS.md](PROGRESS.md) và [DEVELOPMENT_PLAN.md](DEVELOPMENT_PLAN.md).

## 15. Giới hạn không được phép vi phạm
- Không hardcode tài khoản/mật khẩu production.
- Không để nút giả, mock data trong production, hoặc TODO cho nghiệp vụ cốt lõi.
- Không làm sai lệch lịch sử ngày cũ khi rollover hoặc mở lại task.
- Không gửi email trùng hoặc mất email do lỗi giữa DB transaction và queue.
