# Module Context: DASHBOARD (Tổng Quan)

- **Trạng thái**: `[x] Đã triển khai hoàn chỉnh` (Phase 3 + mở rộng tùy biến widget Phase 8)
- **Mục tiêu**: Màn hình làm việc trung tâm thực dụng: thấy ngay kế hoạch hôm nay, việc cần làm, việc quá hạn, việc ưu tiên cao, việc trì hoãn, tiến độ tuần/tháng, mục tiêu và thời gian tập trung.
- **Phạm vi đã triển khai**:
  - Hiển thị ngày hiện tại (`Asia/Ho_Chi_Minh`), trạng thái kế hoạch hôm nay + nút Xác nhận kế hoạch nhanh.
  - Thống kê trong ngày: việc hôm nay (tổng/đang làm), hoàn thành/chưa xong, tiến độ ngày (loại `cancelled`), số việc quá hạn, số việc chuyển tiếp & Inbox.
  - Widget mở rộng có thể bật/tắt linh hoạt (lưu trong `user_settings.dashboard_widgets` qua `POST /dashboard/widgets`): Tiến độ tuần (`WeeklyPlanService`), Tiến độ tháng (`MonthlyPlanService`), Thời gian tập trung hôm nay & tuần này (`TimeTrackingService`), Mục tiêu đang theo đuổi, Ưu tiên cao (P1/P2), Quá hạn, Trì hoãn nhiều lần.
  - Danh sách việc hôm nay (hỗ trợ check hoàn thành + Undo + Right Detail Drawer + thêm nhanh việc hôm nay).
- **Files hiện có**:
  - `app/Services/DashboardService.php`, `app/Http/Controllers/DashboardController.php`
  - `resources/views/dashboard/index.blade.php`
  - Test: `tests/Feature/Reports/DashboardWidgetsTest.php`
- **Chưa hoàn thành**: Không.
- **Known issues**: Chưa có.
