# Module Context: DASHBOARD (Tổng Quan)

- **Trạng thái**: `[x] Đã triển khai nền tảng nghiệp vụ` (Phase 3 — mở rộng widget tuần/tháng/mục tiêu/time tracking & tùy chỉnh widget ở Phase 4, 7, 8)
- **Mục tiêu**: Màn hình làm việc trung tâm thực dụng: thấy ngay kế hoạch hôm nay, việc cần làm, việc quá hạn, việc ưu tiên cao, việc trì hoãn và tiến độ thực tế.
- **Phạm vi đã triển khai**:
  - Hiển thị ngày hiện tại (`Asia/Ho_Chi_Minh`), trạng thái kế hoạch hôm nay + nút Xác nhận kế hoạch nhanh.
  - Thống kê trong ngày: việc hôm nay (tổng/đang làm), hoàn thành/chưa xong, tiến độ ngày (loại `cancelled`), số việc quá hạn, số việc chuyển tiếp & Inbox.
  - Danh sách việc hôm nay (hỗ trợ check hoàn thành + Undo + Right Detail Drawer + thêm nhanh việc hôm nay).
  - Khối Ưu tiên cao (P1/P2), Quá hạn cần xử lý, Trì hoãn nhiều lần.
- **Files hiện có**:
  - `app/Services/DashboardService.php`, `app/Http/Controllers/DashboardController.php`
  - `resources/views/dashboard/index.blade.php`
- **Chưa hoàn thành**: Widget tiến độ tuần/tháng, mục tiêu, thời gian làm việc, thông báo chưa đọc & tùy chỉnh ẩn/hiện widget (Phase 4, 6, 7, 8).
- **Known issues**: Chưa có.
