# Module Context: NOTIFICATION (Thông Báo & Email)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 6)
- **Mục tiêu**: Gửi nhắc nhở đúng giờ qua Email & Trung tâm thông báo trong app, đảm bảo không gửi trùng và có khả năng phục hồi khi SMTP lỗi.
- **Phạm vi**: Email `08:00` nhắc chưa xác nhận kế hoạch ngày; Email `22:00` tổng hợp việc chưa hoàn thành; nhắc deadline/quá hạn/trì hoãn nhiều lần; báo cáo tuần/tháng; Trung tâm thông báo (đọc/chưa đọc/lọc/xóa); gửi email thử & gửi lại thủ công.
- **Business Rules**:
  - `08:00`: Chỉ gửi nếu ngày hiện tại chưa có `daily_plan` hoặc `status === draft`, và không phải `rest_day`.
  - `22:00`: Chỉ gửi 1 email tổng hợp nếu còn task `pending`/`in_progress`. Không rollover lúc `22:00`.
  - Không gửi SMTP trực tiếp trong HTTP request CRUD — luôn qua Queue + `notification_deliveries` (`UNIQUE(idempotency_key)`).
  - Dispatch job sau `DB::afterCommit()`.
  - Email template responsive tiếng Việt, link tuyệt đối `https://workapp.id.vn`, có bản text fallback, không chứa secrets.
- **Data Model & Relationships**: `notifications`, `notification_preferences`, `notification_deliveries`, `task_reminders`.
- **Thành phần dự kiến**: `NotificationDispatcher`, `DailyPlanReminderMail`, `DailyIncompleteReportMail`, `NotificationController`, commands `workapp:send-daily-plan-reminders`, `workapp:send-daily-incomplete-reports`, `workapp:process-reminders`, `workapp:reconcile-notifications`.
- **Luồng Frontend**: Bell icon + unread badge trên Topbar, trang `Trung Tâm Thông Báo | Work App`, phần cấu hình giờ nhắc & gửi thử trong Settings.
- **Validation**: Giờ nhắc định dạng `HH:mm`, email nhận hợp lệ.
- **Module phụ thuộc**: `DAILY_PLAN`, `TASK`, `SETTINGS`, `AUTH`.
- **Edge cases**: SMTP timeout sau khi đã gửi (trạng thái `unknown`), queue retry không tạo delivery trùng, đổi giờ nhắc động trong Settings, server downtime (không spam bù mail lỗi thời).
- **Test cases**: `08:00` các trạng thái plan, `22:00` còn việc vs xong hết, retry & backoff, idempotency key, `Mail::fake` kiểm tra nội dung & link `workapp.id.vn`.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
