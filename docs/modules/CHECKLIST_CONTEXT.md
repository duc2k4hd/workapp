# Module Context: CHECKLIST (Checklist & Subtask)

- **Trạng thái**: `[x] Đã triển khai và kiểm thử thành công` (Phase 2)
- **Mục tiêu**: Chia nhỏ công việc thành checklist item hoặc subtask độc lập.
- **Phạm vi đã triển khai**:
  - Checklist: thêm nhanh bằng Enter, toggle hoàn thành, sửa nội dung, xóa, sắp xếp lại thứ tự, ẩn mục đã hoàn thành, hiển thị tiến độ `X/Y`, chuyển checklist item thành subtask (`convertToSubtask`).
  - Subtask: tạo subtask từ Detail Drawer, xem & mở subtask, chống vòng lặp `parent_id` (`Task::wouldCreateCycle()`).
- **Business Rules**:
  - Checklist item không tự động ghi đè trạng thái task cha.
  - Khi hoàn thành tất cả checklist: gợi ý hoàn thành cha (tự động hoàn thành chỉ chạy khi `user_settings.auto_complete_parent = true`, mặc định `false`).
  - Khi hoàn thành task cha mà còn checklist hoặc subtask chưa xong: trả `409 requires_confirmation` để hỏi xác nhận rõ ràng, không âm thầm đóng toàn bộ con.
  - Mở lại task cha không reset các checklist đã hoàn thành.
- **Files hiện có**:
  - `app/Models/TaskChecklist.php`
  - `app/Services/ChecklistService.php`
  - `app/Http/Controllers/ChecklistController.php`
- **Test cases đã pass**: `tests/Feature/Tasks/ChecklistTest.php` (2 tests) + các test parent/subtask trong `TaskManagementTest.php`.
- **Known issues**: Chưa có.
