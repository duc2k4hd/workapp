# Module Context: TIME_TRACKING (Theo Dõi Thời Gian & Focus)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 7)
- **Mục tiêu**: Ghi nhận chính xác thời gian làm việc thực tế trên từng công việc, hỗ trợ Focus Mode & Pomodoro và phân tách chính xác phiên chạy qua nửa đêm.
- **Phạm vi**: Start/Pause/Resume/Stop timer (hỗ trợ JSON & Blade form), nhập thời gian thủ công, sửa/xóa bản ghi và đồng bộ lại `tasks.actual_minutes`, Focus Mode & Pomodoro.
- **Business Rules**:
  - Tối đa 1 phiên active (`ended_at IS NULL`) cho mỗi `user_id` (khóa `lockForUpdate()`, hỗ trợ `stop_previous` nếu muốn đóng phiên cũ).
  - Tính thời gian bằng UTC timestamp lưu tại backend (`started_at`, `paused_at`, `accumulated_seconds`, `duration_seconds`).
  - Phiên kéo dài qua `00:00` (`Asia/Ho_Chi_Minh`) được `splitDurationByDate()` & `dailyTotalsInRange()` phân bổ chính xác theo từng ngày.
- **Data Model & Relationships**: `TimeEntry` (`time_entries`) belongsTo `User`, `Task` (nullable).
- **Routes**: `focus.index`, `time-entries.{start,manual,pause,resume,stop,update,destroy}`.
- **Controllers & Services**: `TimeEntryController`, `TimeTrackingService`.
- **Luồng Frontend**: Mini timer pill sống trên Topbar (`layouts/app.blade.php` qua `AppServiceProvider`), nút "Tính giờ" trong Task Detail Drawer, trang `resources/views/focus/index.blade.php`, JS đồng hồ `[data-live-timer]`.
- **Validation**: `ended_at > started_at`, `mode in:timer,pomodoro`, `pomodoro_minutes` 1..180.
- **Module phụ thuộc**: `TASK`, `PROJECT`, `REPORT`.
- **Test cases**: `TimeTrackingTest` (vòng đời start/pause/resume/stop, chặn 2 phiên song song, cập nhật `actual_minutes`, validation manual entry, cắt thời lượng qua nửa đêm 23:30–01:00 VN, ownership check 403).
- **Đã hoàn thành**: Toàn bộ module Time Tracking & Focus/Pomodoro. **Chưa hoàn thành**: Không.
- **Known issues**: Chưa có.
