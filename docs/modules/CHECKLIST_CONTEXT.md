# Module Context: CHECKLIST (Checklist & Subtask)

- **Trạng thái**: `[ ] Chưa triển khai` (Phase 2)
- **Mục tiêu**: Chia nhỏ công việc thành checklist item (bước nhỏ nhẹ) hoặc subtask (công việc con độc lập).
- **Phạm vi**: Thêm nhanh bằng Enter, check/bỏ check, kéo thả đổi thứ tự, sửa inline, xóa, ẩn item đã xong, tiến độ `X/Y`, chuyển checklist item thành subtask, quản lý subtask.
- **Business Rules**:
  - Checklist item không tự động ghi đè trạng thái task cha.
  - Khi hoàn thành tất cả item/subtask: gợi ý hoàn thành cha (auto-complete mặc định TẮT).
  - Khi hoàn thành task cha mà còn item/subtask chưa xong: cảnh báo & cho chọn rõ ràng, không âm thầm đóng toàn bộ con.
  - Mở lại task cha không reset checklist đã hoàn thành.
  - Ngăn vòng lặp `parent_id` cho subtask.
- **Data Model & Relationships**: `task_checklists` (`belongsTo Task`) và `tasks.parent_id` (`belongsTo/hasMany Task`).
- **Thành phần dự kiến**: `TaskChecklistController`, `ChecklistService`, `SubtaskController`.
- **Luồng Frontend**: Danh sách checklist trong Detail Drawer, Enter thêm dòng mới, kéo thả sắp xếp + nút lên/xuống cho mobile/keyboard.
- **Validation**: `content` required max 500, `sort_order` integer, kiểm tra cycle `parent_id` trong `TaskService`.
- **Module phụ thuộc**: `TASK_CONTEXT`.
- **Edge cases**: Tạo vòng lặp A -> B -> A, xóa checklist đang sửa, task cha có cả subtask lẫn checklist.
- **Test cases**: Thêm/sửa/xóa/reorder checklist, convert thành subtask, cảnh báo hoàn thành cha, mở lại cha giữ nguyên checklist, chống vòng lặp subtask.
- **Đã hoàn thành**: Chưa. **Chưa hoàn thành**: Toàn bộ module.
- **Known issues**: Chưa có.
