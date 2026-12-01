# Kế Hoạch Triển Khai Theo Phase — Work App

## Phase 0 — Phân tích và thiết kế
- [x] Audit dự án hiện tại, PHP/Laravel/Node/Git/DB.
- [x] Xác định tech stack & kiến trúc Modular Monolith.
- [x] Cập nhật `AGENTS.md` và `README.md`.
- [x] Xây dựng `docs/CONTEXT.md` và các tài liệu nền (`REQUIREMENTS`, `ARCHITECTURE`, `BUSINESS_RULES`, `DATABASE_DESIGN`, `DESIGN_SYSTEM`, `TESTING_PLAN`, `DEPLOYMENT`, `SECURITY`, `DECISIONS`, `KNOWN_ISSUES`).
- [x] Xây dựng 20 file context module trong `docs/modules/`.
- **Tiêu chí nghiệm thu**: Toàn bộ tài liệu Phase 0 đầy đủ, nhất quán, không sai lệch so với code hiện tại.

## Phase 1 — Foundation
- [x] Cấu hình `config/workapp.php`, timezone UTC + hiển thị `Asia/Ho_Chi_Minh`, locale `vi`, chạy migration nền (`jobs`, `user_settings`, mở rộng `users`).
- [x] Cấu hình Vite output vào `public/assets/build`, CSS variables Design System, Lucide SVG components, JS modular.
- [x] Authentication (Login, Logout, Remember, Forgot/Reset Password, Change Password, Rate Limit, Session management, Command tạo Admin `workapp:create-admin`).
- [x] Application Shell (Desktop Sidebar thu gọn được + Topbar; Mobile Bottom Nav + Bottom Sheet + Safe Area), Global Title helper (`PageTitle`), Global Error pages (`403, 404, 419, 429, 500`), `SecurityHeadersMiddleware`.
- [x] Cài đặt nền tảng (`Settings` 5 nhóm: Tài Khoản, Bảo Mật & Phiên, Công Việc, Thông Báo, Giao Diện).
- **Dependency**: Phase 0.
- **Test**: `SupportHelpersTest`, `AuthenticationTest`, `SettingsTest`, `CreateAdminCommandTest`, `ExampleTest` (21/21 pass).

## Phase 2 — Core Task Management
- [x] Enums (`ProjectStatus`) & Migrations (`projects`, `tags`, `tasks`, `task_checklists`, `task_tags`, `task_activities`).
- [x] Task CRUD, Quick Create, Inbox, Soft Delete & Restore, Duplicate, Pin, Sort order, Archive, Bulk Actions, Conflict check.
- [x] Checklist & Subtask (Enter add, toggle, convert to subtask, chống vòng lặp, cảnh báo hoàn thành cha).
- [x] Projects & Tags CRUD + Trash (`TrashController`).
- [x] Chế độ xem List, Kanban, Compact + Bộ lọc, Nhóm & Right Detail Drawer (desktop) / Full-screen Drawer (mobile).
- **Dependency**: Phase 1.
- **Test**: `TaskManagementTest`, `ChecklistTest`, `ProjectTest` (31/31 tests toàn suite pass).

## Phase 3 — Daily Planning
- [x] Enums (`PlanStatus`, `DailyPlanTaskSource`) & Migrations (`daily_plans`, `daily_plan_tasks`).
- [x] `DailyPlanService` & `DailyPlanController`: lập kế hoạch theo ngày, chọn việc từ Inbox/Dự án, Top 3 ưu tiên, việc phát sinh (`is_unplanned`).
- [x] Xác nhận kế hoạch (`confirmed`), Ngày nghỉ (`rest_day`), Tổng kết cuối ngày (`closed` với snapshot lịch sử), sao chép có chủ đích & lịch sử kế hoạch (`/daily-plan/history`).
- [x] Nâng cấp Dashboard Hôm Nay (`DashboardService`) thực dụng.
- **Dependency**: Phase 2.
- **Test**: `DailyPlanTest` (35/35 tests toàn suite pass).

## Phase 4 — Weekly, Monthly và Goals
- [x] Enums (`GoalHorizon`, `GoalProgressMode`, `GoalStatus`) & Migrations (`goals`, `goal_milestones`, `tasks.goal_id` FK, `weekly_plans`, `weekly_plan_tasks`, `monthly_plans`, `monthly_plan_tasks`).
- [x] `WeeklyPlanService` & `WeeklyPlanController`: chuẩn hóa Thứ Hai, phân bổ ngày đồng bộ `task_id`, không đếm trùng, 7 cột desktop / agenda mobile, tổng kết tuần.
- [x] `MonthlyPlanService` & `MonthlyPlanController`: mục tiêu tháng, phân bổ tuần, thống kê theo khoảng ngày thực tế hỗ trợ tuần giao tháng/năm, so sánh tháng trước.
- [x] `GoalService` & `GoalController`: 3 phương pháp tiến độ tách biệt (`task_count`, `metric`, `manual`), cột mốc (`goal_milestones`), liên kết công việc.
- **Dependency**: Phase 3.
- **Test**: `WeeklyAndMonthlyPlanTest`, `GoalTest` (40/40 tests toàn suite pass).

## Phase 5 — Automation (Recurring & Rollover)
- [x] Enum (`RecurrenceFrequency`) & Migrations (`recurring_rules`, `tasks.recurring_rule_id` FK, `task_rollovers`, `scheduler_runs`).
- [x] `RecurrenceService`, `RecurringRuleController` & `workapp:generate-recurring-tasks` (xử lý ngày 31, năm nhuận, `UNIQUE(recurring_rule_id, occurrence_key)`, pause/resume, edit scope).
- [x] `RolloverService`, `RolloverController` & `workapp:rollover-tasks` (`00:00` VN, `lockForUpdate()`, snapshot `daily_plan_tasks`, idempotency, undo thủ công).
- [x] `workapp:reconcile-daily-plans` (phục hồi server downtime), `SchedulerRunService` & Scheduler trong `routes/console.php` với `withoutOverlapping()`.
- **Dependency**: Phase 3, 4.
- **Test**: `RolloverTest`, `RecurrenceTest` (48/48 tests toàn suite pass).

## Phase 6 — Notification & Email
- [x] Migrations (`notifications`, `notification_preferences`, `notification_deliveries`, `task_reminders`).
- [x] Email templates responsive tiếng Việt + text fallback (`https://workapp.id.vn`, escape an toàn).
- [x] `NotificationDispatcher`, `SendNotificationDeliveryJob` (`tries = 3`, backoff, `DB::afterCommit()`, sanitize errors) & Outbox/Idempotency.
- [x] Dynamic scheduler commands (`08:00`, `22:00`, reminders, weekly/monthly reports, `reconcile-notifications`).
- [x] Trung tâm thông báo (`/notifications`), bell badge trên Topbar, cài đặt mở rộng & nút Gửi email thử.
- **Dependency**: Phase 5.
- **Test**: `NotificationTest` (54/54 tests toàn suite pass).

## Phase 7 — Productivity
- [x] Calendar View (Ngày, Tuần, Tháng, Agenda, kéo thả đổi ngày, xuất ICS).
- [x] Time Tracking (`time_entries`, 1 phiên active, xử lý qua nửa đêm) + Focus Mode + Pomodoro + Mini timer trên Topbar.
- [x] Global Search & Command Palette (`Ctrl+K`/`Cmd+K`) + Saved Filters (`saved_filters`).
- [x] Notes (`notes`, pin, chuyển thành công việc) & Attachments (`task_attachments`, public/private disk, preview/download, `workapp:cleanup-temp-files`).
- **Dependency**: Phase 2, 3.
- **Test**: `CalendarAndSearchTest`, `TimeTrackingTest`, `NoteAndAttachmentTest` (62/62 tests toàn suite pass).

## Phase 8 — Reporting
- [x] Dashboard hoàn chỉnh (tùy chỉnh bật/tắt widget lưu vào `user_settings.dashboard_widgets`, tích hợp tuần/tháng/mục tiêu/thời gian tập trung).
- [x] Báo cáo Ngày / Tuần / Tháng / Quý / Năm / Tùy chọn, so sánh kỳ trước, hiệu suất dự án & mục tiêu, phát hiện việc trì hoãn nhiều lần (`rollover_count` vs `delayed_days`).
- [x] Export CSV (UTF-8 BOM + chống CSV formula injection) / Excel `.xlsx` (OOXML `ZipArchive`) / JSON.
- **Dependency**: Phase 4, 5, 7.
- **Test**: `ReportAndExportTest`, `DashboardWidgetsTest` (65/65 tests toàn suite pass).

## Phase 9 — PWA và Mobile
- [x] Web App Manifest (`/manifest.webmanifest`), bộ 5 PWA PNG icons sinh qua `workapp:generate-pwa-icons` tại `storage/app/public/pwa/`.
- [x] Service Worker (`/sw.js`, `Service-Worker-Allowed: /`) chỉ cache static assets (`public/assets/build/*`, `/storage/pwa/*`) & `/offline`, không cache dữ liệu cá nhân, xóa cache khi logout + `Cache-Control: no-store`.
- [x] Meta iOS/Android, prompt cập nhật SW mới, hướng dẫn Add to Home Screen iOS, Mobile UI (`pb-safe`, input `>= 16px`, bottom nav 5 mục).
- **Dependency**: Phase 1–8.
- **Test**: `PwaAndMobileTest`, `AuthenticationTest` (68/68 tests toàn suite pass).

## Phase 10 — Hardening
- [x] Security audit (XSS escaping, Mass Assignment protection, private backup/attachment access, path traversal/Zip Slip guards) & Performance/DB index audit + tối ưu `SearchService` với benchmark >= 10.000 tasks, 100 projects.
- [x] Full regression suite (`72/72` tests pass).
- [x] Backup & Restore (`BackupService`, `BackupController`, `workapp:backup` lưu `.zip` ngoài public tại `storage/app/private/backups/`, yêu cầu password + `KHOI PHUC`) & Thùng rác auto-cleanup (`workapp:cleanup-trash`) theo `trash_retention_days`.
- **Dependency**: Phase 9.
- **Test**: `BackupAndCleanupTest`, `SecurityAndPerformanceAuditTest` (72/72 tests toàn suite pass).

## Phase 11 — Production
- [x] Cấu hình chuẩn production `https://workapp.id.vn` (`.env.production.example`, `public/robots.txt` chặn crawl, Nginx TLS/assets/security, Cron & Supervisor Queue Worker trong `docs/DEPLOYMENT.md`).
- [x] Health check (`/up`, `/health` JSON tối giản, `workapp:health-check` CLI), kiểm tra `route:cache` + `view:cache` + `config:cache`, Production Readiness Checklist.
- **Dependency**: Phase 10.
- **Test**: `ProductionReadinessTest`, full suite (`74/74` tests pass, `687` assertions).
