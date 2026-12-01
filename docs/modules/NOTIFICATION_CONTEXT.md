# Module Context: NOTIFICATION (Thông Báo & Email)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 6)
- **Mục tiêu**: Gửi nhắc nhở đúng giờ qua Email & Trung tâm thông báo trong app, chống gửi trùng và phục hồi khi SMTP lỗi.
- **Phạm vi đã triển khai**:
  - Email `08:00` nhắc chưa xác nhận kế hoạch ngày (`DailyPlanReminderMail`, tôn trọng giờ đổi động trong Settings, bỏ qua `confirmed`/`closed`/`rest_day`).
  - Email `22:00` tổng hợp công việc chưa hoàn thành (`DailyIncompleteReportMail`, bỏ qua nếu đã xong hết, không thực hiện rollover lúc 22:00).
  - Nhắc deadline sắp đến, việc quá hạn, việc trì hoãn nhiều lần, custom `task_reminders`, báo cáo tuần & tháng (`TaskAlertMail`, `PeriodicSummaryMail`).
  - Kiến trúc Outbox/Delivery Log (`notification_deliveries` với `UNIQUE(idempotency_key)`), dispatch `SendNotificationDeliveryJob` sau `DB::afterCommit()`, retry 3 lần với backoff `[60, 300, 900]`, sanitize thông tin nhạy cảm trong `last_error`.
  - Reconciliation (`workapp:reconcile-notifications`): requeue `pending` bị rơi > 2 phút và đánh dấu `unknown` cho `processing` kẹt > 15 phút.
  - Trung tâm thông báo (`/notifications`), badge unread trên Topbar, nhật ký gửi email & gửi lại thủ công, nút gửi thử email trong Settings.
- **Files hiện có**:
  - `app/Models/{NotificationPreference,NotificationDelivery,TaskReminder}.php`, `app/Support/AppUrl.php`
  - `app/Mail/{DailyPlanReminderMail,DailyIncompleteReportMail,TaskAlertMail,PeriodicSummaryMail}.php`, `resources/views/emails/*`
  - `app/Notifications/WorkAppNotification.php`, `app/Jobs/SendNotificationDeliveryJob.php`
  - `app/Services/NotificationDispatcher.php`, `app/Http/Controllers/{NotificationController,TaskReminderController}.php`
  - `app/Console/Commands/{SendDailyPlanRemindersCommand,SendDailyIncompleteReportsCommand,ProcessRemindersCommand,SendWeeklyReportsCommand,SendMonthlyReportsCommand,ReconcileNotificationsCommand}.php`
  - `resources/views/notifications/index.blade.php`
- **Test cases đã pass**: `tests/Feature/Notifications/NotificationTest.php` (6 tests).
- **Known issues**: Chưa có.
