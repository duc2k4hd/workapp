# Tiến Độ Dự Án — Work App

**Cập nhật lần cuối**: 01/12/2026

## Tóm tắt trạng thái các Phase
- **Phase 0 — Phân tích và thiết kế**: [x] Đã hoàn thành bộ tài liệu thiết kế, quy tắc nghiệp vụ, ERD, kế hoạch & context 20 module.
- **Phase 1 — Foundation**: [x] Đã triển khai và kiểm thử thành công (21 tests / 119 assertions pass).
- **Phase 2 — Core Task Management**: [x] Đã triển khai và kiểm thử thành công (31 tests / 235 assertions pass).
- **Phase 3 — Daily Planning**: [x] Đã triển khai và kiểm thử thành công (35 tests / 279 assertions pass).
- **Phase 4 — Weekly, Monthly và Goals**: [x] Đã triển khai và kiểm thử thành công (40 tests / 343 assertions pass).
- **Phase 5 — Automation**: [x] Đã triển khai và kiểm thử thành công (48 tests / 411 assertions pass).
- **Phase 6 — Notification & Email**: [x] Đã triển khai và kiểm thử thành công (54 tests / 453 assertions pass; Vite build tại `public/assets/build`).
- **Phase 7 — Productivity**: [ ] Chưa triển khai.
- **Phase 8 — Reporting**: [ ] Chưa triển khai.
- **Phase 9 — PWA và Mobile**: [ ] Chưa triển khai.
- **Phase 10 — Hardening**: [ ] Chưa triển khai.
- **Phase 11 — Production**: [ ] Chưa triển khai.

## Chi tiết bước tiếp theo
1. Bắt đầu **Phase 7 — Productivity**:
   - **Calendar View**: Ngày, Tuần, Tháng, Agenda trên giao diện + xuất lịch `.ics`.
   - **Time Tracking & Focus Mode / Pomodoro**: `time_entries` (tối đa 1 phiên active/tài khoản, timestamp UTC tại backend, cắt chính xác phiên chạy qua nửa đêm `00:00` VN khi tính theo ngày).
   - **Global Search & Saved Filters**: `Ctrl+K` / `Cmd+K` Command Palette, server-side pagination, highlight an toàn, `saved_filters`.
   - **Notes & Attachments**: `notes` (nhanh, ngày, task, dự án, chuyển thành task) và `task_attachments` (public disk cho ảnh, private disk + auth route cho tài liệu nhạy cảm, kiểm tra MIME thực tế, `workapp:cleanup-temp-files`).
