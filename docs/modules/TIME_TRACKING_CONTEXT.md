# Module Context: TIME_TRACKING (Theo Dõi Thời Gian & Focus)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 7)
- **Mục tiêu**: Ghi nhận chính xác thời gian làm việc thực tế trên từng công việc, hỗ trợ Focus Mode & Pomodoro và báo cáo chính xác qua nửa đêm.
- **Phạm vi**: Start/Pause/Resume/Stop timer, nhập thời gian thủ công, sửa thời gian có log lịch sử, Focus Mode, Pomodoro tùy chỉnh, tổng thời gian theo ngày/dự án, so sánh dự kiến vs thực tế.
- **Business Rules**:
  - Tối đa 1 phiên active (`ended_at IS NULL`) cho mỗi `user_id`.
  - Tính thời gian bằng UTC timestamp lưu tại backend (`started_at`, `paused_at`, `accumulated_seconds`), không dựa vào `setInterval` JS.
  - Phiên kéo dài qua `00:00` (`Asia/Ho_Chi_Minh`) phải được cắt và phân bổ đúng thời lượng cho từng ngày khi thống kê.
- **Data Model & Relationships**: `time_entries` belongsTo `User`, `Task` (nullable).
- **Thành phần dự kiến**: `TimeEntryController`, `TimeTrackingService`, `StoreManualTimeRequest`.
- **Luồng Frontend**: Mini timer trên Topbar, widget trong Task Detail Drawer, trang Focus Mode / Pomodoro toàn màn hình gọn nhẹ.
- **Validation**: `ended_at > started_at`, không chồng lấn vô lý khi nhập thủ công, `duration_seconds > 0`.
- **Module phụ thuộc**: `TASK`, `PROJECT`, `REPORT`.
- **Edge cases**: Refresh trang khi đang chạy timer, mở trên 2 thiết bị, bắt đầu phiên mới khi phiên cũ chưa dừng (tự dừng hoặc cảnh báo rõ), phiên chạy qua `00:00`.
- **Test cases**: Start/pause/resume/stop, 1 phiên active duy nhất, cắt thời lượng qua nửa đêm, sửa thời gian ghi lịch sử.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
